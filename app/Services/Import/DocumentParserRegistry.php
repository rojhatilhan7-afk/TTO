<?php

namespace App\Services\Import;

use ZipArchive;

/**
 * Merkezi çok formatlı belge parser kayıt defteri.
 * Desteklenenler: XLSX, XLS, CSV, TSV, ODS, JSON, XML, DOCX, PPTX, PDF, TXT, MD, RTF, PNG/JPG/TIFF (OCR hazırlık).
 * ZIP tabanlı Office belgelerinde ZIP bomb kontrolü zorunludur.
 */
class DocumentParserRegistry
{
    public const MAX_ZIP_ENTRIES = 2000;

    public const MAX_ZIP_UNCOMPRESSED_BYTES = 104857600; // 100 MB

    public function __construct(private SmartSpreadsheetReader $spreadsheetReader) {}

    public function validateSafety(string $absolutePath, string $extension): void
    {
        $ext = strtolower($extension);
        if (in_array($ext, ['xlsx', 'docx', 'pptx', 'ods'], true)) {
            $zip = new ZipArchive();
            if ($zip->open($absolutePath) !== true) {
                throw new \InvalidArgumentException('Bozuk veya geçersiz ZIP tabanlı Office dosyası.');
            }
            if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
                $zip->close();
                throw new \InvalidArgumentException('Dosya güvenlik sınırını aşıyor (çok fazla arşiv öğesi / olası ZIP bomb).');
            }
            $totalUncompressed = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $totalUncompressed += (int) ($stat['size'] ?? 0);
                if ($totalUncompressed > self::MAX_ZIP_UNCOMPRESSED_BYTES) {
                    $zip->close();
                    throw new \InvalidArgumentException('Sıkıştırılmış dosya açıldığında 100 MB güvenlik sınırını aşıyor.');
                }
            }
            $zip->close();
        }
    }

    /** @return array{sheets: array, selected_sheet: string, headers: array, header_row_index: int, skipped_banner_rows: int, rows: array, column_types: array, preview_text: ?string, warnings: array} */
    public function parse(string $absolutePath, string $extension, ?string $sheetName = null): array
    {
        $ext = strtolower($extension);
        $this->validateSafety($absolutePath, $ext);

        if (in_array($ext, ['xlsx', 'xls', 'csv', 'tsv', 'ods'], true)) {
            $sheets = $this->spreadsheetReader->inspectSheets($absolutePath, $ext);
            $chosen = $sheetName ?: ($sheets[0]['name'] ?? strtoupper($ext));
            $data = $this->spreadsheetReader->readSheet($absolutePath, $ext, $chosen);

            return [
                'sheets' => $sheets,
                'selected_sheet' => $chosen,
                'headers' => $data['headers'],
                'header_row_index' => $data['header_row_index'],
                'skipped_banner_rows' => $data['skipped_banner_rows'],
                'rows' => $data['rows'],
                'column_types' => $data['column_types'],
                'preview_text' => null,
                'warnings' => $data['skipped_banner_rows'] > 0
                    ? ["İlk {$data['skipped_banner_rows']} satır başlık/not satırı olarak atlandı; gerçek sütun başlıkları Satır {$data['header_row_index']} üzerinde tespit edildi."]
                    : [],
            ];
        }

        if ($ext === 'json') {
            return $this->parseJson($absolutePath);
        }
        if ($ext === 'xml') {
            return $this->parseXml($absolutePath);
        }
        if ($ext === 'docx') {
            return $this->parseDocx($absolutePath);
        }
        if ($ext === 'pptx') {
            return $this->parsePptx($absolutePath);
        }
        if ($ext === 'pdf') {
            return $this->parsePdf($absolutePath);
        }
        if (in_array($ext, ['txt', 'md', 'rtf'], true)) {
            return $this->parseTextDocument($absolutePath, $ext);
        }
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'tiff'], true)) {
            return $this->parseImageOcr($absolutePath);
        }

        throw new \InvalidArgumentException("Desteklenmeyen dosya formatı: .{$ext}");
    }

    private function parseJson(string $path): array
    {
        $decoded = json_decode(file_get_contents($path) ?: '', true);
        if (! is_array($decoded)) {
            throw new \InvalidArgumentException('Geçersiz JSON dosyası.');
        }
        $list = array_is_list($decoded) ? $decoded : [$decoded];
        $headers = [];
        $rows = [];
        foreach ($list as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }
            $row = [];
            foreach ($item as $k => $v) {
                $key = (string) $k;
                $headers[$key] = true;
                $row[$key] = is_scalar($v) ? $this->spreadsheetReader->sanitizeCell($v) : json_encode($v, JSON_UNESCAPED_UNICODE);
            }
            $rows[] = ['row_number' => $idx + 1, 'data' => $row];
        }
        $headerList = array_keys($headers);

        return $this->documentResult('JSON', $headerList, $rows, null);
    }

    private function parseXml(string $path): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($path, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $xml) {
            throw new \InvalidArgumentException('Geçersiz veya bozuk XML dosyası.');
        }
        $headers = [];
        $rows = [];
        $i = 1;
        foreach ($xml->children() as $child) {
            $row = [];
            foreach ($child->children() as $field) {
                $k = $field->getName();
                $headers[$k] = true;
                $row[$k] = $this->spreadsheetReader->sanitizeCell((string) $field);
            }
            if (! empty($row)) {
                $rows[] = ['row_number' => $i++, 'data' => $row];
            }
        }

        return $this->documentResult('XML', array_keys($headers), $rows, null);
    }

    private function parseDocx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('DOCX dosyası açılamadı.');
        }
        $xmlStr = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! $xmlStr) {
            throw new \InvalidArgumentException('DOCX içeriği (word/document.xml) bulunamadı.');
        }

        $dom = new \DOMDocument();
        @$dom->loadXML($xmlStr, LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = [];
        foreach ($xpath->query('//w:body/w:p') as $p) {
            $txt = trim($p->textContent);
            if ($txt !== '') {
                $paragraphs[] = $txt;
            }
        }
        $fullText = implode("\n", $paragraphs);

        // 1. Önce Word içindeki tablo varsa çıkar
        $tables = $xpath->query('//w:tbl');
        if ($tables && $tables->length > 0) {
            $rawTable = [];
            foreach ($xpath->query('.//w:tr', $tables->item(0)) as $tr) {
                $rowCells = [];
                foreach ($xpath->query('.//w:tc', $tr) as $tc) {
                    $rowCells[] = trim(preg_replace('/\s+/', ' ', $tc->textContent) ?? '');
                }
                if (! empty(array_filter($rowCells))) {
                    $rawTable[] = $rowCells;
                }
            }
            if (count($rawTable) >= 2 && count($rawTable[0]) >= 2) {
                $headers = $rawTable[0];
                $rows = [];
                foreach (array_slice($rawTable, 1) as $i => $cells) {
                    $assoc = [];
                    foreach ($headers as $ci => $h) {
                        $assoc[$h] = $this->spreadsheetReader->sanitizeCell($cells[$ci] ?? '');
                    }
                    $rows[] = ['row_number' => $i + 2, 'data' => $assoc];
                }

                return $this->documentResult('DOCX Tablo', $headers, $rows, $fullText);
            }
        }

        // 2. Tablo yoksa anahtar: değer satırlarını yapılandırılmış kayda dönüştür
        return $this->extractStructuredRecordFromText('DOCX Belge', $fullText);
    }

    private function parsePptx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('PPTX dosyası açılamadı.');
        }
        $texts = [];
        for ($i = 1; $i <= 200; $i++) {
            $slideXml = $zip->getFromName("ppt/slides/slide{$i}.xml");
            if ($slideXml === false) {
                break;
            }
            $clean = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace('</a:p>', "\n", $slideXml))) ?? '');
            if ($clean !== '') {
                $texts[] = "Slayt {$i}: {$clean}";
            }
        }
        $zip->close();

        return $this->extractStructuredRecordFromText('PPTX Sunum', implode("\n", $texts));
    }

    private function parsePdf(string $path): array
    {
        $raw = file_get_contents($path) ?: '';
        if (! str_starts_with($raw, '%PDF-')) {
            throw new \InvalidArgumentException('Geçersiz PDF dosya başlığı.');
        }

        $extracted = [];
        // 1. FlateDecode sıkıştırılmış akışlardan metin çıkar
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = $stream;
                }
                if (preg_match_all('/\(([^()]*)\)\s*Tj/s', $decoded, $matches)) {
                    $extracted[] = implode(' ', $matches[1]);
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $decoded, $tjMatches)) {
                    foreach ($tjMatches[1] as $arr) {
                        if (preg_match_all('/\(([^()]*)\)/', $arr, $parts)) {
                            $extracted[] = implode('', $parts[1]);
                        }
                    }
                }
            }
        }

        // 2. PDF içinde düz metin (sıkıştırılmamış) varsa
        if (empty($extracted) && preg_match_all('/\(([^()]{3,})\)/', $raw, $plain)) {
            $extracted = $plain[1];
        }

        $text = trim(implode("\n", array_map(fn ($s) => str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $s), $extracted)));
        $warnings = [];
        if ($text === '') {
            $warnings[] = 'PDF metin katmanı çıkarılamadı (taranmış görsel PDF olabilir). OCR veya manuel düzenleme gereklidir.';
        }

        return $this->extractStructuredRecordFromText('PDF Belge', $text, $warnings);
    }

    private function parseTextDocument(string $path, string $ext): array
    {
        $text = file_get_contents($path) ?: '';
        if ($ext === 'rtf') {
            $text = preg_replace('/\\\\[a-z]+\d* ?|[{}]/i', '', $text) ?? $text;
        }

        return $this->extractStructuredRecordFromText(strtoupper($ext), trim($text));
    }

    private function parseImageOcr(string $path): array
    {
        // Tesseract kuruluysa çalıştır, yoksa asla sahte OCR üretme
        $tesseract = trim((string) shell_exec('which tesseract 2>/dev/null'));
        if ($tesseract === '') {
            return [
                'sheets' => [['name' => 'Görsel (OCR)', 'rows' => 0, 'columns' => 0]],
                'selected_sheet' => 'Görsel (OCR)',
                'headers' => [],
                'header_row_index' => 1,
                'skipped_banner_rows' => 0,
                'rows' => [],
                'column_types' => [],
                'preview_text' => null,
                'warnings' => ['Sunucuda OCR motoru (Tesseract) kurulu değil. Görsel belge analiz edilemedi; veriler doğrulanmadan aktarılmaz.'],
            ];
        }

        $outBase = tempnam(sys_get_temp_dir(), 'tto_ocr_');
        @exec(escapeshellcmd($tesseract).' '.escapeshellarg($path).' '.escapeshellarg($outBase).' -l tur+eng 2>/dev/null');
        $text = file_exists($outBase.'.txt') ? trim((string) file_get_contents($outBase.'.txt')) : '';
        @unlink($outBase);
        @unlink($outBase.'.txt');

        return $this->extractStructuredRecordFromText('OCR Görsel', $text, ['OCR ile çıkarılan alanlar manuel doğrulama gerektirir.']);
    }

    /**
     * Düz metin / DOCX / PDF / PPTX içeriğinden "Alan: Değer" çiftlerini ve uzun özeti yapılandırılmış satıra dönüştürür.
     */
    private function extractStructuredRecordFromText(string $sheetLabel, string $text, array $warnings = []): array
    {
        $record = [];
        $lines = preg_split('/\r?\n/', $text) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            if ($k !== '' && $v !== '' && mb_strlen($k) <= 60) {
                $record[$k] = $this->spreadsheetReader->sanitizeCell($v);
            }
        }

        if ($text !== '' && ! isset($record['Özet']) && ! isset($record['Proje Özeti']) && ! isset($record['Açıklama'])) {
            $record['Belge Özeti'] = mb_substr($text, 0, 4000);
        }

        $headers = array_keys($record);
        $rows = ! empty($record) ? [['row_number' => 1, 'data' => $record]] : [];

        return $this->documentResult($sheetLabel, $headers, $rows, $text, $warnings);
    }

    private function documentResult(string $sheetLabel, array $headers, array $rows, ?string $previewText, array $warnings = []): array
    {
        return [
            'sheets' => [['name' => $sheetLabel, 'rows' => count($rows), 'columns' => count($headers)]],
            'selected_sheet' => $sheetLabel,
            'headers' => $headers,
            'header_row_index' => 1,
            'skipped_banner_rows' => 0,
            'rows' => $rows,
            'column_types' => array_fill_keys($headers, 'metin'),
            'preview_text' => $previewText,
            'warnings' => $warnings,
        ];
    }
}
