<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExporter
{
    /**
     * Stream a UTF-8 CSV download (with BOM for Excel compatibility and formula-injection guard).
     * Every export ends with the store copyright and the "Powered by Vendra • Developed by FiveNeurals" credit.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens currency symbols & accented characters cleanly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safeCell'], $row));
            }

            // Footer: copyright + credit, so every export carries them.
            fputcsv($out, []);
            fputcsv($out, [brand()->copyrightText()]);
            fputcsv($out, [brand()->creditText()]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralize spreadsheet formula triggers (=, +, -, @, tab, CR) on untrusted strings.
     */
    private static function safeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = (string) $value;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value)) {
            return "'" . $text;
        }

        return $text;
    }
}
