<?php

namespace App\Domain\Report\Services;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public function exportCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $headers);

        foreach ($rows as $row) {
            $values = [];
            foreach ($headers as $header) {
                $key = str_replace(' ', '_', strtolower($header));
                $values[] = $row[$key] ?? $row[$header] ?? '';
            }
            fputcsv($stream, $values);
        }

        rewind($stream);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ]);
    }

    public function exportJson(array $data, string $filename): JsonResponse
    {
        return response()->json($data)->header('Content-Disposition', "attachment; filename=\"{$filename}.json\"");
    }
}
