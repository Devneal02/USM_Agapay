<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class SecureUpload
{
    private const ALLOWED_MIMES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'text/plain',
        'image/png',
        'image/jpeg',
        'image/webp',
        'image/gif',
    ];

    private const ALLOWED_EXTENSIONS = [
        'pdf', 'docx', 'xlsx', 'xls', 'csv', 'txt',
        'jpg', 'jpeg', 'png', 'webp', 'gif',
    ];

    private const IMAGE_MIMES = [
        'image/png',
        'image/jpeg',
        'image/webp',
        'image/gif',
    ];

    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    private const AVATAR_MAX_FILE_SIZE = 5 * 1024 * 1024;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasFile('avatar')) {
            $this->validateUpload($request->file('avatar'), self::AVATAR_MAX_FILE_SIZE, self::IMAGE_MIMES, 'avatar');
        }

        if ($request->hasFile('files')) {
            $files = $request->file('files');
            $files = is_array($files) ? $files : [$files];

            foreach ($files as $file) {
                $this->validateUpload($file, self::MAX_FILE_SIZE, self::ALLOWED_MIMES, 'files');
            }
        }

        return $next($request);
    }

    /**
     * Validate a single uploaded file: size, MIME, extension (allowlist),
     * magic-byte check, and a best-effort ClamAV scan.
     */
    private function validateUpload(
        \Illuminate\Http\UploadedFile $file,
        int $maxBytes,
        array $allowedMimes,
        string $field,
    ): void {
        if ($file->getSize() > $maxBytes) {
            throw new BadRequestHttpException(sprintf('File exceeds the maximum allowed size of %dMB.', $maxBytes / 1024 / 1024));
        }

        $mime = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeOk = in_array($mime, $allowedMimes, true);
        $extOk = in_array($extension, self::ALLOWED_EXTENSIONS, true);

        if (!$mimeOk && !$extOk) {
            throw new BadRequestHttpException("File type '{$mime}' is not allowed.");
        }

        // Magic-byte check: trust the file's actual content, not the
        // client-supplied MIME/extension header.
        $magicMime = $this->detectMagicMime($file);
        if ($magicMime !== null && !in_array($magicMime, $allowedMimes, true)) {
            throw new BadRequestHttpException("File type '{$magicMime}' is not allowed.");
        }

        $virusScanner = app(\App\Domain\Security\Services\VirusScanService::class);
        try {
            $virusScanner->scan($file);
        } catch (\App\Domain\Security\Exceptions\VirusDetectedException $e) {
            throw new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * Sniff the real MIME type from the file's magic bytes using finfo.
     * Returns null when detection is unavailable so validation can proceed
     * on the client-supplied values.
     */
    private function detectMagicMime(\Illuminate\Http\UploadedFile $file): ?string
    {
        $path = $file->getRealPath();
        if ($path === false || !is_readable($path)) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return null;
        }

        try {
            $detected = finfo_file($finfo, $path);
        } finally {
            finfo_close($finfo);
        }

        return $detected === false ? null : $detected;
    }
}
