<?php
declare(strict_types=1);

namespace app\support;

use think\Response;

final class Csv
{
    public static function download(string $filename, array $headers, iterable $rows): Response
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers, escape: '');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(static fn (mixed $value): mixed => is_string($value) && preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value, array_values($row)), escape: '');
        }
        rewind($stream);
        $content = stream_get_contents($stream) ?: '';
        fclose($stream);
        
        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^a-zA-Z0-9_.-]/', '', $filename) . '"',
        ]);
    }
}
