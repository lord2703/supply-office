<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

// CSV downloads.
class CsvExport
{
    // Streams a CSV download.
    public static function download(string $filePrefix, array $header, iterable $rows): StreamedResponse
    {
        return response()->stream(function () use ($header, $rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $header);
            foreach ($rows as $row) {
                fputcsv($file, array_map([self::class, 'cell'], $row));
            }
            fclose($file);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filePrefix . now()->format('Ymd_His') . '.csv"',
        ]);
    }

    // Stops a cell from running as a spreadsheet formula.
    public static function cell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && !is_numeric($value)
            && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
