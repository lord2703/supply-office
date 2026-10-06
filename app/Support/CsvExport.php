<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExport
{
    /**
     * Stream a CSV download named "<prefix><timestamp>.csv".
     *
     * @param  array<int, string>                $header
     * @param  iterable<int, array<int, mixed>>  $rows
     */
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

    /**
     * Text starting with = + - @ (or a tab/CR) is run as a formula by Excel
     * and other spreadsheet apps; prefix it with ' so it shows as text.
     * Numbers are left as they are.
     */
    public static function cell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && !is_numeric($value)
            && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
