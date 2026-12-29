<?php

namespace App\Services\Import;

use Illuminate\Support\Carbon;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * XLSX, XLS, CSV, TSV ve ODS dosyalarını çok sayfalı, akıllı başlık satırı tespitiyle,
 * Türkçe tarih/para uyumlu ve formül enjeksiyonuna karşı korumalı okur.
 */
class SmartSpreadsheetReader
{
    /** @return array<int, array{name: string, rows: int, columns: int}> */
    public function inspectSheets(string $absolutePath, string $extension): array
    {
        $ext = strtolower($extension);

        if (in_array($ext, ['csv', 'tsv'], true)) {
            $rows = $this->readDelimitedRows($absolutePath, $ext === 'tsv' ? "\t" : null, 5000);
            $headerIdx = $this->detectHeaderRowIndex($rows);
            $colCount = isset($rows[$headerIdx]) ? count($rows[$headerIdx]) : 0;

            return [['name' => strtoupper($ext), 'rows' => max(0, count($rows) - $headerIdx - 1), 'columns' => $colCount]];
        }

        if ($ext === 'xlsx') {
            $reader = new XlsxReader();
            $reader->open($absolutePath);
            $sheets = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                $previewRows = [];
                $totalNonEmpty = 0;
                $colCount = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();
                    if ($this->isEmptyRow($cells)) {
                        continue;
                    }
                    $totalNonEmpty++;
                    if (count($previewRows) < 15) {
                        $previewRows[] = $cells;
                    }
                    $colCount = max($colCount, count($cells));
                }
                $headerIdx = $this->detectHeaderRowIndex($previewRows);
                $sheets[] = [
                    'name' => $sheet->getName(),
                    'rows' => max(0, $totalNonEmpty - $headerIdx - 1),
                    'columns' => $colCount,
                ];
            }
            $reader->close();

            return $sheets;
        }

        // XLS veya ODS (PhpSpreadsheet)
        if (! class_exists(IOFactory::class)) {
            throw new \RuntimeException(strtoupper($ext).' formatı için phpoffice/phpspreadsheet paketi gereklidir.');
        }

        $spreadsheet = IOFactory::load($absolutePath);
        $sheets = [];
        foreach ($spreadsheet->getAllSheets() as $ws) {
            $all = $ws->toArray(null, false, false, false);
            $nonEmpty = array_values(array_filter($all, fn ($r) => ! $this->isEmptyRow($r)));
            $headerIdx = $this->detectHeaderRowIndex(array_slice($nonEmpty, 0, 15));
            $highestCol = isset($nonEmpty[$headerIdx]) ? count($nonEmpty[$headerIdx]) : 0;
            $sheets[] = [
                'name' => $ws->getTitle(),
                'rows' => max(0, count($nonEmpty) - $headerIdx - 1),
                'columns' => $highestCol,
            ];
        }
        $spreadsheet->disconnectWorksheets();

        return $sheets;
    }

    /**
     * Akıllı başlık tespiti yaparak üstteki başlık/banner/not satırlarını atlar ve gerçek tabloyu döner.
     *
     * @return array{headers: array<int, string>, header_row_index: int, skipped_banner_rows: int, rows: array<int, array{row_number: int, data: array<string, mixed>}>, column_types: array<string, string>}
     */
    public function readSheet(string $absolutePath, string $extension, ?string $sheetName = null, int $maxRows = 5000): array
    {
        $ext = strtolower($extension);
        $rawRows = match ($ext) {
            'csv' => $this->readDelimitedRows($absolutePath, null, $maxRows + 20),
            'tsv' => $this->readDelimitedRows($absolutePath, "\t", $maxRows + 20),
            'xlsx' => $this->readXlsxRows($absolutePath, $sheetName, $maxRows + 20),
            'xls', 'ods' => $this->readPhpSpreadsheetRows($absolutePath, $sheetName, $maxRows + 20),
            default => throw new \InvalidArgumentException("Desteklenmeyen tablo türü: .{$ext}"),
        };

        if (empty($rawRows)) {
            return ['headers' => [], 'header_row_index' => 1, 'skipped_banner_rows' => 0, 'rows' => [], 'column_types' => []];
        }

        $headerIdx = $this->detectHeaderRowIndex($rawRows);

        $headers = [];
        $used = [];
        foreach ($rawRows[$headerIdx] as $colIdx => $val) {
            $h = trim($this->sanitizeCell($val));
            if ($h === '') {
                continue; // Başlıksız tamamen boş sütunları atla
            }
            $base = $h;
            $n = 2;
            while (isset($used[$h])) {
                $h = "{$base} ({$n})";
                $n++;
            }
            $used[$h] = true;
            $headers[$colIdx] = $h;
        }

        $rows = [];
        $samples = [];
        foreach ($rawRows as $idx => $cells) {
            if ($idx <= $headerIdx || $this->isEmptyRow($cells)) {
                continue;
            }
            // Alt kısımdaki tek hücreli toplam/dipnot satırlarını veri olarak alma
            $nonEmptyVals = array_filter($cells, fn ($c) => trim($this->sanitizeCell($c)) !== '');
            if (count($nonEmptyVals) === 1 && count($headers) >= 4) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $colIdx => $colName) {
                $val = $this->sanitizeCell($cells[$colIdx] ?? null);
                $assoc[$colName] = $val;
                if ($val !== '' && count($samples[$colName] ?? []) < 25) {
                    $samples[$colName][] = $val;
                }
            }
            $rows[] = ['row_number' => $idx + 1, 'data' => $assoc];
            if (count($rows) >= $maxRows) {
                break;
            }
        }

        $columnTypes = [];
        foreach ($headers as $colName) {
            $columnTypes[$colName] = $this->inferColumnType($samples[$colName] ?? []);
        }

        return [
            'headers' => array_values($headers),
            'header_row_index' => $headerIdx + 1,
            'skipped_banner_rows' => $headerIdx,
            'rows' => $rows,
            'column_types' => $columnTypes,
        ];
    }

    /**
     * İlk 15 satırı tarayarak birleştirilmiş başlık/banner/not satırlarını atlar ve gerçek sütun başlık satırını bulur.
     */
    public function detectHeaderRowIndex(array $rawRows): int
    {
        $allSynonyms = ModuleImportRegistry::allNormalizedSynonyms();
        $bestIdx = 0;
        $bestScore = -1;
        $limit = min(15, count($rawRows));

        for ($i = 0; $i < $limit; $i++) {
            $cells = $rawRows[$i] ?? [];
            $nonEmpty = [];
            foreach ($cells as $c) {
                $t = trim($this->sanitizeCell($c));
                if ($t !== '') {
                    $nonEmpty[] = $t;
                }
            }

            $count = count($nonEmpty);
            if ($count === 0) {
                continue;
            }

            // Tek hücreli banner / başlık / açıklama satırı (ör: A1:O1 merged) çok düşük puan alır
            if ($count === 1) {
                $score = 1;
            } else {
                $synHits = 0;
                $textCells = 0;
                foreach ($nonEmpty as $cellText) {
                    if (! is_numeric(str_replace([',', '.', ' '], '', $cellText))) {
                        $textCells++;
                    }
                    $norm = ModuleImportRegistry::normalize($cellText);
                    if (isset($allSynonyms[$norm])) {
                        $synHits += 2;
                    } else {
                        foreach ($allSynonyms as $syn => $_) {
                            if (strlen($syn) >= 4 && str_contains($norm, $syn)) {
                                $synHits += 1;
                                break;
                            }
                        }
                    }
                }
                $score = ($synHits * 15) + ($textCells * 3) + $count;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $i;
            }
        }

        return $bestIdx;
    }

    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_bool($value)) {
            return $value ? 'Evet' : 'Hayır';
        }

        $str = trim((string) $value);
        $str = preg_replace('/^\xEF\xBB\xBF/', '', $str) ?? $str;

        if ($str !== '' && preg_match('/^[=+@\t\r]/', $str)) {
            $str = ltrim($str, "=+@\t\r");
        } elseif (str_starts_with($str, '-') && ! preg_match('/^-\d+([.,]\d+)?$/', $str)) {
            $str = ltrim($str, '-');
        }

        return trim($str);
    }

    public static function parseDate(?string $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }

        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 70000 && class_exists(ExcelDate::class)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $v))->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        foreach (['d.m.Y', 'd/m/Y', 'Y-m-d', 'Y/m/d', 'd-m-Y', 'd.m.y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat('!'.$fmt, $v);
                if ($dt && $dt->year >= 1950 && $dt->year <= 2100) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    public static function parseMoney(?string $value): ?float
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $clean = preg_replace('/(TL|TRY|USD|EUR|₺|\$|€|\s)/iu', '', $v) ?? '';
        if ($clean === '') {
            return null;
        }

        if (str_contains($clean, '.') && str_contains($clean, ',')) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? round((float) $clean, 2) : null;
    }

    public static function parseBoolean(?string $value): ?bool
    {
        $norm = ModuleImportRegistry::normalize((string) $value);
        if ($norm === '') {
            return null;
        }
        if (in_array($norm, ['var', 'evet', 'yes', 'true', '1', 'aktif', 'mevcut'], true)) {
            return true;
        }
        if (in_array($norm, ['yok', 'hayir', 'no', 'false', '0', 'pasif'], true)) {
            return false;
        }

        return null;
    }

    private function readDelimitedRows(string $path, ?string $forcedDelimiter, int $limit): array
    {
        $sample = file_get_contents($path, false, null, 0, 4096) ?: '';
        $delimiter = $forcedDelimiter ?? (substr_count($sample, ';') >= substr_count($sample, ',') ? ';' : ',');

        $readPath = $path;
        $tmpPath = null;
        if (! mb_check_encoding($sample, 'UTF-8')) {
            $full = file_get_contents($path) ?: '';
            $converted = @iconv('WINDOWS-1254', 'UTF-8//IGNORE', $full) ?: mb_convert_encoding($full, 'UTF-8', 'ISO-8859-9');
            $tmpPath = tempnam(sys_get_temp_dir(), 'tto_csv_');
            file_put_contents($tmpPath, $converted);
            $readPath = $tmpPath;
        }

        $options = new CsvOptions();
        $options->FIELD_DELIMITER = $delimiter;
        $reader = new CsvReader($options);
        $reader->open($readPath);

        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
                if (count($rows) >= $limit) {
                    break 2;
                }
            }
        }
        $reader->close();
        if ($tmpPath && file_exists($tmpPath)) {
            @unlink($tmpPath);
        }

        return $rows;
    }

    private function readXlsxRows(string $path, ?string $sheetName, int $limit): array
    {
        $reader = new XlsxReader();
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            if ($sheetName !== null && $sheetName !== '' && $sheet->getName() !== $sheetName) {
                continue;
            }
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
                if (count($rows) >= $limit) {
                    break;
                }
            }
            break;
        }
        $reader->close();

        return $rows;
    }

    private function readPhpSpreadsheetRows(string $path, ?string $sheetName, int $limit): array
    {
        if (! class_exists(IOFactory::class)) {
            throw new \RuntimeException('XLS/ODS dosyaları için phpoffice/phpspreadsheet gereklidir.');
        }
        $spreadsheet = IOFactory::load($path);
        $ws = ($sheetName && $spreadsheet->sheetNameExists($sheetName))
            ? $spreadsheet->getSheetByName($sheetName)
            : $spreadsheet->getActiveSheet();

        // calculateFormulas = false -> güvenilmeyen Excel formülleri asla çalıştırılmaz
        $all = $ws->toArray(null, false, false, false);
        $spreadsheet->disconnectWorksheets();

        return array_slice($all, 0, $limit);
    }

    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $c) {
            if (trim($this->sanitizeCell($c)) !== '') {
                return false;
            }
        }

        return true;
    }

    private function inferColumnType(array $values): string
    {
        if (empty($values)) {
            return 'bos';
        }
        $total = count($values);
        $dates = 0;
        $moneys = 0;
        $emails = 0;

        foreach ($values as $v) {
            if (filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $emails++;
            } elseif (self::parseDate($v) !== null && ! is_numeric($v)) {
                $dates++;
            } elseif (self::parseMoney($v) !== null) {
                $moneys++;
            }
        }

        if ($emails / $total >= 0.7) {
            return 'email';
        }
        if ($dates / $total >= 0.7) {
            return 'tarih';
        }
        if ($moneys / $total >= 0.7) {
            return 'sayi_para';
        }

        return 'metin';
    }
}
