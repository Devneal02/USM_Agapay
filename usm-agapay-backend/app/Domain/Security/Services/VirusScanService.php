<?php

namespace App\Domain\Security\Services;

use App\Domain\Security\Exceptions\VirusDetectedException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Socket\Raw\Factory;
use Xenolope\Quahog\Client;

class VirusScanService
{
    /**
     * Scan an uploaded file for viruses using ClamAV.
     * Gracefully skips if the socket extension is missing or ClamAV is unreachable.
     *
     * @throws VirusDetectedException if a virus is found.
     */
    public function scan(UploadedFile $file): void
    {
        // Typically something like tcp://clamav:3310 in docker-compose
        $clamAvHost = config('services.clamav.host', 'tcp://127.0.0.1:3310');
        $timeout = config('services.clamav.timeout', 5);

        try {
            if (!extension_loaded('sockets')) {
                Log::warning('ClamAV scan skipped: sockets extension not loaded.');
                return;
            }

            $socketFactory = new Factory();
            $socket = $socketFactory->createClient($clamAvHost, $timeout);

            $quahog = new Client($socket, $timeout, PHP_NORMAL_READ);
            $quahog->startSession();

            // ClamAV must have access to the file path, or you must stream it.
            // scanResourceStream or scanFile.
            $stream = fopen($file->getRealPath(), 'rb');
            if (! $stream) {
                Log::warning('ClamAV scan skipped: could not open file stream.');
                return;
            }

            $result = $quahog->scanResourceStream($stream);
            fclose($stream);

            $quahog->endSession();

            if ($result->isFound()) {
                Log::alert("Virus detected in file upload", [
                    'file' => $file->getClientOriginalName(),
                    'virus' => $result->getReason()
                ]);
                throw new VirusDetectedException("Malware detected: {$result->getReason()}");
            }
            
            Log::info("File scanned clean", ['file' => $file->getClientOriginalName()]);
            
        } catch (\Throwable $e) {
            if ($e instanceof VirusDetectedException) {
                throw $e;
            }
            
            Log::warning("ClamAV scan failed to execute. Proceeding without scan.", [
                'error' => $e->getMessage(),
                'class' => get_class($e),
            ]);
        }
    }
}
