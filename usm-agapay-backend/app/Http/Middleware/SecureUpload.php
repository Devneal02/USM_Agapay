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
        'image/png',
        'image/jpeg',
    ];

    private const ALLOWED_EXTENSIONS = [
        'pdf', 'docx', 'xlsx', 'jpg', 'jpeg', 'png',
    ];

    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasFile('files')) {
            $files = $request->file('files');
            $files = is_array($files) ? $files : [$files];
            
            $virusScanner = app(\App\Domain\Security\Services\VirusScanService::class);

            foreach ($files as $file) {
                if ($file->getSize() > self::MAX_FILE_SIZE) {
                    throw new BadRequestHttpException('File exceeds the maximum allowed size of 10MB.');
                }

                $mime = $file->getMimeType();
                $extension = strtolower($file->getClientOriginalExtension());
                $mimeOk = in_array($mime, self::ALLOWED_MIMES, true);
                $extOk = in_array($extension, self::ALLOWED_EXTENSIONS, true);

                if (!$mimeOk && !$extOk) {
                    throw new BadRequestHttpException("File type '{$mime}' is not allowed.");
                }
                
                try {
                    $virusScanner->scan($file);
                } catch (\App\Domain\Security\Exceptions\VirusDetectedException $e) {
                    // Using 422 Unprocessable Entity per prompt requirements
                    throw new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException($e->getMessage());
                }
            }
        }

        return $next($request);
    }
}
