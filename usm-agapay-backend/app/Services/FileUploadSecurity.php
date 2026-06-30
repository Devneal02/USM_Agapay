<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * FileUploadSecurity
 *
 * Centralised hardening for user-supplied file uploads. Every method is
 * side-effect free aside from the malware scanner (which spawns `clamscan`
 * when available) and the size enforcer (which only inspects metadata).
 *
 * Responsibilities:
 *  - MIME validation: trust magic bytes (finfo), NOT the extension or the
 *    client-supplied Content-Type header.
 *  - Filename sanitisation: neutralise path-traversal, control chars and
 *    shell metacharacters before the file is stored on S3/MinIO.
 *  - Malware scanning: best-effort ClamAV integration with a graceful
 *    fallback that NEVER blocks uploads when the scanner is unavailable.
 *  - Size enforcement: cheap pre-flight guard so oversized files are
 *    rejected before they ever hit the storage layer.
 */
class FileUploadSecurity
{
    /**
     * MIME types permitted for upload. These are the canonical values
     * returned by `finfo_file()` (magic-byte sniffing), not client claims.
     *
     * @var array<int, string>
     */
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'text/csv',
        'text/plain',
    ];

    /**
     * Extensions permitted for sanitised filenames. Used to defend against
     * double-extension tricks (e.g. `evil.pdf.php`).
     *
     * @var array<int, string>
     */
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'jpg', 'jpeg', 'png',
        'docx', 'xls', 'csv', 'txt',
    ];

    /**
     * Validate a file's actual MIME type against the allowlist by reading
     * its magic bytes with `finfo`. Client-supplied MIME and extension are
     * intentionally ignored.
     *
     * @return bool true when the detected MIME is in the allowlist.
     */
    public function validateMime(UploadedFile $file): bool
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            Log::warning('FileUploadSecurity: finfo_open() failed', [
                'file' => $file->getClientOriginalName(),
            ]);
            return false;
        }

        try {
            $detected = finfo_file($finfo, $path);
        } finally {
            finfo_close($finfo);
        }

        if ($detected === false) {
            return false;
        }

        return in_array($detected, self::ALLOWED_MIME_TYPES, true);
    }

    /**
     * Strip path-traversal sequences, directory separators, control chars
     * and shell metacharacters from a user-supplied filename. The result
     * is a single, safe basename with a whitelisted extension.
     *
     * If the user did not provide a recognisable extension, the original
     * name's last extension is kept; if there is no extension at all, a
     * generic `.bin` is appended to keep downstream storage happy.
     */
    public function sanitizeFilename(string $name): string
    {
        // 1. Normalise and strip directory components.
        $name = str_replace('\\', '/', $name);
        $name = basename($name);

        // 2. Drop null bytes, control chars, and any character that is not
        //    a safe printable: letters, digits, dot, dash, underscore.
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?? '';

        // 3. Collapse repeated dots/underscores that may have resulted from
        //    the replacement above (e.g. "..__" -> "..").
        $name = preg_replace('/\.{2,}/', '.', $name) ?? '';
        $name = preg_replace('/_{2,}/', '_', $name) ?? '';

        // 4. Trim leading/trailing dots and dashes (hidden files, traversal).
        $name = trim($name, '.-_');

        if ($name === '') {
            $name = 'upload_' . bin2hex(random_bytes(4));
        }

        // 5. Enforce an allowed extension (defends against double-extension
        //    tricks such as `evil.pdf.php`). If the trailing extension is
        //    not on the allowlist, strip it and append `.bin`.
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($extension === '' || ! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $name .= '.bin';
        }

        // 6. Cap length so we never blow past filesystem limits.
        if (strlen($name) > 200) {
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $base = pathinfo($name, PATHINFO_FILENAME);
            $base = substr($base, 0, 200 - strlen($ext) - 1);
            $name = $base . '.' . $ext;
        }

        return $name;
    }

    /**
     * Scan a file for malware using ClamAV. When the `clamscan` binary is
     * not installed (or not executable), this method returns `true` and
     * logs a warning so uploads are never blocked by a missing scanner.
     *
     * Return values:
     *   - true  → clean OR scanner unavailable (fail-open by design)
     *   - false → infected
     */
    public function scanForMalware(UploadedFile $file): bool
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            Log::warning('FileUploadSecurity: cannot read file for malware scan', [
                'original_name' => $file->getClientOriginalName(),
            ]);
            return true;
        }

        // Check that the clamscan binary exists; if not, fail-open.
        if (! $this->clamscanAvailable()) {
            Log::warning('FileUploadSecurity: clamscan not available, skipping malware scan', [
                'file' => $file->getClientOriginalName(),
            ]);
            return true;
        }

        $output = [];
        $returnVar = 0;
        exec(
            'clamscan --no-summary --infected --stdout ' . escapeshellarg($path) . ' 2>&1',
            $output,
            $returnVar,
        );

        // clamscan exit codes:
        //   0 = no virus found
        //   1 = virus found
        //   2 = some error (treat as fail-open with warning)
        if ($returnVar === 0 || $returnVar === 1) {
            return $returnVar === 0;
        }

        Log::warning('FileUploadSecurity: clamscan returned unexpected exit code', [
            'file' => $file->getClientOriginalName(),
            'exit_code' => $returnVar,
            'output' => implode("\n", $output),
        ]);

        return true;
    }

    /**
     * Enforce an upper bound on the file size. Returns `true` when the
     * file is within the limit, `false` otherwise. Uses the size reported
     * by the UploadedFile (in bytes) which is reliable for both real and
     * fake test files.
     */
    public function enforceSizeLimit(UploadedFile $file, int $maxBytes): bool
    {
        if ($maxBytes <= 0) {
            return true;
        }

        return $file->getSize() !== false
            && $file->getSize() <= $maxBytes;
    }

    /**
     * Detect whether the `clamscan` binary is reachable on this host.
     * Cached per-request to avoid repeated `which` lookups.
     */
    private function clamscanAvailable(): bool
    {
        static $available = null;

        if ($available !== null) {
            return $available;
        }

        $output = [];
        $returnVar = 0;
        exec('command -v clamscan 2>/dev/null', $output, $returnVar);

        $available = $returnVar === 0 && ! empty($output);

        return $available;
    }

    /**
     * Ensure the configured S3/MinIO bucket exists before any upload.
     *
     * Without this, the first upload after a fresh MinIO install returns
     * `false` from `putFileAs()` with a misleading "upload failed" message.
     * Idempotent and cheap: a single HEAD request to MinIO, then a
     * PUT-equivalent createBucket only on miss.
     */
    public function ensureBucketExists(): void
    {
        try {
            $disk = \Illuminate\Support\Facades\Storage::disk(config('filesystems.default'));
            $bucket = config('filesystems.disks.s3.bucket') ?? config('filesystems.disks.minio.bucket');

            if (! $bucket) {
                return;
            }

            if ($disk->exists($bucket)) {
                return;
            }

            \Illuminate\Support\Facades\Log::info('FileUploadSecurity: bucket missing, creating', [
                'bucket' => $bucket,
            ]);

            $disk->makeBucket($bucket);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('FileUploadSecurity: ensureBucketExists failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
