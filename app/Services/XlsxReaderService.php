<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca spreadsheet .xlsx / .csv ringan tanpa dependency Composer eksternal.
 * Menggunakan ZipArchive + SimpleXML bawaan PHP 8.
 */
final class XlsxReaderService
{
    /**
     * Membaca seluruh sheet dari file .xlsx atau .csv.
     *
     * @return array<string, list<array<int, string>>>
     */
    public function read(string $filePath, string $originalName = ''): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('File tidak ditemukan: ' . $filePath);
        }

        $ext = strtolower(pathinfo($originalName !== '' ? $originalName : $filePath, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            $sheetName = pathinfo($originalName !== '' ? $originalName : $filePath, PATHINFO_FILENAME) ?: 'CSV';
            return [$sheetName => $this->readCsv($filePath)];
        }

        return $this->readXlsx($filePath);
    }

    /**
     * @return list<array<int, string>>
     */
    private function readCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        $firstLine = fgets($handle) ?: '';
        rewind($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $row = [];
            foreach ($data as $colIdx => $cell) {
                $row[(int) $colIdx] = trim((string) ($cell ?? ''));
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return array<string, list<array<int, string>>>
     */
    private function readXlsx(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Gagal membuka file XLSX. Pastikan file tidak rusak atau terenkripsi.');
        }

        try {
            $sharedStrings = $this->parseSharedStrings($zip);
            $sheetTargets = $this->parseWorkbookSheets($zip);

            $result = [];
            foreach ($sheetTargets as $sheetName => $targetPath) {
                $xmlStr = $zip->getFromName($targetPath);
                if ($xmlStr === false) {
                    continue;
                }
                $result[$sheetName] = $this->parseWorksheet($xmlStr, $sharedStrings);
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function parseSharedStrings(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStr === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if (!$xml instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = trim((string) $si->t);
            } else {
                $buf = '';
                foreach ($si->r as $run) {
                    $buf .= (string) ($run->t ?? '');
                }
                $strings[] = trim($buf);
            }
        }

        return $strings;
    }

    /**
     * @return array<string, string>
     */
    private function parseWorkbookSheets(ZipArchive $zip): array
    {
        $wbXmlStr = $zip->getFromName('xl/workbook.xml');
        $relsXmlStr = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbXmlStr === false) {
            throw new RuntimeException('Struktur xl/workbook.xml tidak ditemukan di dalam XLSX.');
        }

        $rels = [];
        if ($relsXmlStr !== false) {
            $relsXml = @simplexml_load_string($relsXmlStr);
            if ($relsXml instanceof SimpleXMLElement) {
                foreach ($relsXml->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = (string) ($rel['Target'] ?? '');
                    $target = ltrim($target, '/');
                    if (!str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    $rels[$id] = $target;
                }
            }
        }

        $wbXml = @simplexml_load_string($wbXmlStr);
        if (!$wbXml instanceof SimpleXMLElement) {
            throw new RuntimeException('Gagal membaca metadata sheet pada XLSX.');
        }

        $namespaces = $wbXml->getNamespaces(true);
        $rNs = $namespaces['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        $sheets = [];
        $idx = 1;
        if (isset($wbXml->sheets->sheet)) {
            foreach ($wbXml->sheets->sheet as $sheet) {
                $name = (string) ($sheet['name'] ?? "Sheet{$idx}");
                $attrs = $sheet->attributes($rNs);
                $relId = (string) ($attrs['id'] ?? '');
                $target = $rels[$relId] ?? "xl/worksheets/sheet{$idx}.xml";
                $sheets[$name] = $target;
                $idx++;
            }
        }

        return $sheets;
    }

    /**
     * @param list<string> $sharedStrings
     * @return list<array<int, string>>
     */
    private function parseWorksheet(string $xmlStr, array $sharedStrings): array
    {
        $xml = @simplexml_load_string($xmlStr);
        if (!$xml instanceof SimpleXMLElement || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowEl) {
            $rowIndex = (int) ($rowEl['r'] ?? (count($rows) + 1));
            $rowData = [];

            foreach ($rowEl->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $this->columnRefToIndex($ref);
                $type = (string) ($cell['t'] ?? '');
                $value = '';

                if ($type === 's') {
                    $ssIdx = (int) ($cell->v ?? -1);
                    $value = $sharedStrings[$ssIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $value .= (string) ($run->t ?? '');
                        }
                    }
                } elseif ($type === 'str' || $type === 'b' || $type === 'e') {
                    $value = (string) ($cell->v ?? '');
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                $rowData[$colIdx] = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
            }

            if ($rowData !== []) {
                ksort($rowData);
                $rows[$rowIndex] = $rowData;
            }
        }

        ksort($rows);
        return array_values($rows);
    }

    private function columnRefToIndex(string $cellRef): int
    {
        if (!preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return 0;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }
}
