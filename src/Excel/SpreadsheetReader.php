<?php

declare(strict_types=1);

namespace Velox\Excel;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

final class SpreadsheetReader
{
    /**
     * @return list<array<string, string>>
     */
    public static function readAssociativeRows(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'csv', 'txt' => self::readCsv($path),
            'xlsx' => self::readXlsx($path),
            default => throw new RuntimeException('Unsupported file type. Upload .xlsx or .csv.'),
        };
    }

    /**
     * @return list<array<string, string>>
     */
    private static function readCsv(string $path): array
    {
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Could not open uploaded file.');
        }

        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }

        $header = fgetcsv($fh);
        if ($header === false) {
            fclose($fh);
            throw new RuntimeException('The file is empty.');
        }

        $header = array_map(static fn($h) => trim((string) $h), $header);
        $rows = [];

        while (($row = fgetcsv($fh)) !== false) {
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }
            if (count($row) < count($header)) {
                $row = array_pad($row, count($header), '');
            }

            $assoc = [];
            foreach ($header as $i => $col) {
                if ($col === '') {
                    continue;
                }
                $assoc[$col] = trim((string) ($row[$i] ?? ''));
            }
            if ($assoc !== []) {
                $rows[] = $assoc;
            }
        }

        fclose($fh);

        return $rows;
    }

    /**
     * @return list<array<string, string>>
     */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Could not open Excel file.');
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = self::loadXml($sharedXml);
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $shared[] = (string) $si->t;
                } else {
                    $text = '';
                    foreach ($si->r as $run) {
                        $text .= (string) $run->t;
                    }
                    $shared[] = $text;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            // Fall back to first worksheet entry.
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (is_string($name) && preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Excel worksheet not found.');
        }

        $sheet = self::loadXml($sheetXml);
        $matrix = [];

        foreach ($sheet->sheetData->row as $row) {
            $rIndex = (int) $row['r'] - 1;
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                if (!preg_match('/^([A-Z]+)/', $ref, $m)) {
                    continue;
                }
                $cIndex = self::columnIndex($m[1]);
                $type = (string) ($cell['t'] ?? '');
                $value = '';

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $value = $shared[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($cell->is->t ?? '');
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                $matrix[$rIndex][$cIndex] = trim($value);
            }
        }

        if ($matrix === []) {
            return [];
        }

        ksort($matrix);
        $headerRow = $matrix[array_key_first($matrix)] ?? [];
        ksort($headerRow);
        $headers = [];
        foreach ($headerRow as $col => $label) {
            $headers[$col] = trim((string) $label);
        }

        $rows = [];
        $first = true;
        foreach ($matrix as $rowCells) {
            if ($first) {
                $first = false;
                continue;
            }
            $assoc = [];
            $empty = true;
            foreach ($headers as $col => $label) {
                if ($label === '') {
                    continue;
                }
                $val = trim((string) ($rowCells[$col] ?? ''));
                $assoc[$label] = $val;
                if ($val !== '') {
                    $empty = false;
                }
            }
            if (!$empty) {
                $rows[] = $assoc;
            }
        }

        return $rows;
    }

    private static function loadXml(string $xml): SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $element = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$element instanceof SimpleXMLElement) {
            throw new RuntimeException('Invalid Excel XML content.');
        }

        return $element;
    }

    private static function columnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $n = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }

        return $n - 1;
    }
}
