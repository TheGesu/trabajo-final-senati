<?php
declare(strict_types=1);

final class Pdf
{
    public static function report(string $title, array $lines): string
    {
        $pages = array_chunk($lines ?: ['Sin registros.'], 37);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $references = [];
        foreach ($pages as $i => $rows) {
            $page = 4 + $i * 2;
            $content = $page + 1;
            $references[] = "$page 0 R";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $content 0 R >>";
            $stream = self::line('TecnoSoluciones · ' . $title, 790, 18);
            foreach ($rows as $j => $row) {
                $stream .= self::line($row, 753 - 19 * $j, 10);
            }
            $stream .= self::line('Página ' . ($i + 1) . ' de ' . count($pages), 34, 9);
            $objects[$content] = '<< /Length ' . strlen($stream) . " >>\nstream\n$stream" . 'endstream';
        }
        $objects[2] = '<< /Type /Pages /Count ' . count($pages) . ' /Kids [' . implode(' ', $references) . '] >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = ["0000000000 65535 f \n"];
        foreach ($objects as $id => $object) {
            $offsets[] = sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }
        $position = strlen($pdf);
        $count = count($offsets);
        return $pdf . "xref\n0 $count\n" . implode('', $offsets)
            . "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$position\n%%EOF\n";
    }

    private static function line(string $text, int $y, int $size): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text) ?: '';
        $encoded = substr(preg_replace('/[\x00-\x1F]/', ' ', $encoded), 0, 96);
        $encoded = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
        return "BT /F1 $size Tf 36 $y Td ($encoded) Tj ET\n";
    }
}
