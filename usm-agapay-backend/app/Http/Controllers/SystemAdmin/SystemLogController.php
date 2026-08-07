<?php

namespace App\Http\Controllers\SystemAdmin;

use App\Http\Controllers\Controller;
use App\Http\Traits\QueryFilterTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;

/**
 * SystemLogController
 *
 * Read-only viewer for the backend application log (storage/logs/laravel.log).
 * Only system administrators with the system.logs.view permission may access it.
 */
class SystemLogController extends Controller
{
    use QueryFilterTrait;

    private const LEVELS = ['DEBUG', 'INFO', 'NOTICE', 'WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'];

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'level' => ['nullable', 'string', 'in:' . implode(',', self::LEVELS)],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $path = storage_path('logs/laravel.log');

        $entries = [];
        $current = null;

        if (File::exists($path)) {
            foreach (File::lines($path) as $line) {
                $line = rtrim($line, "\r\n");

                if (preg_match('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})\] (?:[a-z]+\.)?(' . implode('|', self::LEVELS) . '):\s*(.*)$/', $line, $matches)) {
                    if ($current !== null) {
                        $entries[] = $current;
                    }
                    $current = [
                        'timestamp' => $matches[1],
                        'level' => $matches[2],
                        'message' => $matches[3],
                        'context' => '',
                    ];
                } elseif ($current !== null) {
                    $context = $current['context'];
                    $current['context'] = ($context === '' ? '' : $context . "\n") . $line;
                }
            }

            if ($current !== null) {
                $entries[] = $current;
            }
        }

        $entries = array_reverse($entries);

        if ($request->filled('level')) {
            $level = (string) $request->string('level');
            $entries = array_values(array_filter($entries, fn (array $entry) => $entry['level'] === $level));
        }

        if ($request->filled('search')) {
            $search = mb_strtolower((string) $request->string('search'));
            $entries = array_values(array_filter(
                $entries,
                fn (array $entry) => mb_strpos(mb_strtolower($entry['message'] . "\n" . $entry['context']), $search) !== false
            ));
        }

        foreach ($entries as &$entry) {
            $entry['context'] = mb_strimwidth($entry['context'], 0, 4000, '…');
        }
        unset($entry);

        $page = max((int) $request->integer('page', 1), 1);
        $perPage = min(max((int) $request->integer('per_page', 25), 1), 100);
        $slice = array_slice($entries, ($page - 1) * $perPage, $perPage);

        $paginator = new LengthAwarePaginator(
            array_values($slice),
            count($entries),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return $this->paginatedResponse($paginator);
    }
}
