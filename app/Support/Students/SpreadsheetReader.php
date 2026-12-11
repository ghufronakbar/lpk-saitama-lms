<?php

namespace App\Support\Students;

use Carbon\CarbonImmutable;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Minimal reader for the first sheet of an .xlsx file, or a .csv file.
 * Enough for importing a student list without extra Composer packages
 * (cPanel-friendly). Returns rows as lists of strings.
 */
final class SpreadsheetReader
{
    /**
     * @return list<list<string>>
     */
    public static function read(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'xlsx' => self::readXlsx($path),
            'csv', 'txt' => self::readCsv($path),
            default => throw new RuntimeException('Format berkas tidak didukung. Pakai .xlsx atau .csv.'),
        };
    }

    /**
     * Excel stores dates as days since 1899-12-30.
     */
    public static function excelDate(float $serial): string
    {
        return CarbonImmutable::create(1899, 12, 30)->addDays((int) floor($serial))->toDateString();
    }

    /**
     * @return list<list<string>>
     */
    private static function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($content, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn ($value) => trim((string) $value), $row);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas Excel tidak bisa dibuka.');
        }

        try {
            $shared = self::sharedStrings($zip);
            $sheetPath = self::firstSheetPath($zip);
            $xml = $zip->getFromName($sheetPath);

            if ($xml === false) {
                throw new RuntimeException('Sheet pertama tidak ditemukan.');
            }

            $sheet = new SimpleXMLElement($xml);
            $rows = [];

            foreach ($sheet->sheetData->row as $row) {
                $cells = [];

                foreach ($row->c as $cell) {
                    $column = self::columnIndex((string) $cell['r']);
                    $cells[$column] = self::cellValue($cell, $shared);
                }

                if ($cells === []) {
                    continue;
                }

                $line = array_fill(0, max(array_keys($cells)) + 1, '');

                foreach ($cells as $index => $value) {
                    $line[$index] = trim($value);
                }

                $rows[] = $line;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $strings = [];

        foreach ((new SimpleXMLElement($xml))->si as $item) {
            // Rich text is split into runs (<r><t>..</t></r>).
            $strings[] = isset($item->t) ? (string) $item->t : implode('', array_map('strval', $item->xpath('.//*[local-name()="t"]') ?: []));
        }

        return $strings;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $book = new SimpleXMLElement($workbook);
        $book->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $sheet = $book->xpath('//m:sheets/m:sheet')[0] ?? null;

        if ($sheet === null) {
            return 'xl/worksheets/sheet1.xml';
        }

        $relationId = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];

        foreach ((new SimpleXMLElement($rels))->Relationship as $relation) {
            if ((string) $relation['Id'] === $relationId) {
                $target = ltrim((string) $relation['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @param  list<string>  $shared
     */
    private static function cellValue(SimpleXMLElement $cell, array $shared): string
    {
        $type = (string) $cell['t'];

        return match ($type) {
            's' => $shared[(int) $cell->v] ?? '',
            'inlineStr' => (string) ($cell->is->t ?? ''),
            'b' => ((string) $cell->v) === '1' ? 'ya' : 'tidak',
            default => (string) $cell->v,
        };
    }

    private static function columnIndex(string $reference): int
    {
        $letters = preg_replace('/\d+/', '', $reference) ?? 'A';
        $index = 0;

        foreach (str_split(strtoupper($letters)) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }
}
