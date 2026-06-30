<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * HealthController
 *
 * Detailed health endpoint (V6 §25 — performance baseline + health dashboard).
 * Surfaces per-dependency liveness for the admin health dashboard, with
 * graceful degradation: any failed check flips the top-level status to
 * 'degraded' but the response is always 200 so the UI can render badges.
 *
 * Public on purpose: load balancers / monitoring agents may probe this
 * without an auth token. The endpoint is intentionally read-only and
 * never exposes credentials, hostnames, or stack traces.
 */
class HealthController extends Controller
{
    public function detailed(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'storage' => $this->checkStorage(),
            'reverb' => $this->checkReverb(),
        ];

        $status = collect($checks)->contains(fn (array $check): bool => ! $check['ok'])
            ? 'degraded'
            : 'healthy';

        return response()->json([
            'status' => $status,
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return array{ok: bool, latency_ms?: float, error?: string}
     */
    private function checkDatabase(): array
    {
        $start = microtime(true);
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');

            return [
                'ok' => true,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $e) {
            Log::warning('health: database check failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'error' => 'unreachable',
            ];
        }
    }

    /**
     * @return array{ok: bool, latency_ms?: float, error?: string}
     */
    private function checkStorage(): array
    {
        $start = microtime(true);
        try {
            $disk = Storage::disk();
            $probe = '_health_probe_'.uniqid('', true);
            $disk->put($probe, 'ok');
            $contents = $disk->get($probe);
            $disk->delete($probe);

            if ($contents !== 'ok') {
                return [
                    'ok' => false,
                    'error' => 'readback mismatch',
                ];
            }

            return [
                'ok' => true,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $e) {
            Log::warning('health: storage check failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'error' => 'unreachable',
            ];
        }
    }

    /**
     * @return array{ok: bool, latency_ms?: float, error?: string}
     */
    private function checkReverb(): array
    {
        $host = (string) (config('broadcasting.connections.reverb.options.host')
            ?? config('reverb.servers.reverb.host')
            ?? '127.0.0.1');
        $port = (int) (config('broadcasting.connections.reverb.options.port')
            ?? config('reverb.servers.reverb.port')
            ?? 8080);

        // The Reverb container is the only network peer that listens on its
        // configured port. Reach for the server health probe (always 200 on
        // a healthy node) via a 1-second TCP+HTTP timeout.
        $url = "http://{$host}:{$port}/";

        $start = microtime(true);
        try {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['ok' => false, 'error' => 'curl init failed'];
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_TIMEOUT => 1,
                CURLOPT_NOBODY => true,
            ]);
            curl_exec($ch);
            $errno = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if ($errno !== 0 || $httpCode >= 500) {
                return ['ok' => false, 'error' => 'unreachable'];
            }

            return [
                'ok' => true,
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $e) {
            Log::warning('health: reverb check failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'unreachable'];
        }
    }
}
