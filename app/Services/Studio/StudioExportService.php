<?php

namespace App\Services\Studio;

use App\Models\Document;
use App\Models\StudioDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Belge Stüdyosu çoklu çıktı servisi: PDF, DOCX (OOXML), XLSX (tablo çıkarımı), HTML ve private arşive kaydetme.
 */
class StudioExportService
{
    public function toPdfResponse(StudioDocument $doc): Response
    {
        $settings = $doc->page_settings_json ?? [];
        $size = in_array($settings['size'] ?? 'a4', ['a4', 'a5', 'letter'], true) ? $settings['size'] : 'a4';
        $orientation = ($settings['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';

        $safeBodyHtml = HtmlSanitizer::clean($doc->body_html);
        $pdf = Pdf::loadView('studyo.pdf', ['doc' => $doc, 'settings' => $settings, 'safeBodyHtml' => $safeBodyHtml])
            ->setPaper($size, $orientation);

        $filename = Str::slug($doc->document_no.'-'.$doc->title).'.pdf';

        return $pdf->download($filename);
    }

    public function toPdfBytes(StudioDocument $doc): string
    {
        $settings = $doc->page_settings_json ?? [];
        $size = in_array($settings['size'] ?? 'a4', ['a4', 'a5', 'letter'], true) ? $settings['size'] : 'a4';
        $orientation = ($settings['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';

        $safeBodyHtml = HtmlSanitizer::clean($doc->body_html);

        return Pdf::loadView('studyo.pdf', ['doc' => $doc, 'settings' => $settings, 'safeBodyHtml' => $safeBodyHtml])
            ->setPaper($size, $orientation)
            ->output();
    }

    /** Geçerli, Türkçe UTF-8 destekli OOXML .docx üretir. */
    public function toDocxResponse(StudioDocument $doc): Response
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'tto_docx_').'.docx';
        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('DOCX arşivi oluşturulamadı.');
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $paragraphsXml = $this->htmlToWordXml($doc);

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$paragraphsXml
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            .'</w:body></w:document>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $bytes = file_get_contents($tmpPath) ?: '';
        @unlink($tmpPath);

        $filename = Str::slug($doc->document_no.'-'.$doc->title).'.docx';

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Belgedeki HTML tablolarını (yoksa paragrafları) gerçek XLSX olarak dışa aktarır. */
    public function toXlsxResponse(StudioDocument $doc): StreamedResponse
    {
        $rows = $this->extractTablesOrLines($doc);
        $filename = Str::slug($doc->document_no.'-'.$doc->title).'.xlsx';

        return new StreamedResponse(function () use ($rows) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map(fn ($v) => (string) $v, $row)));
            }
            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function toHtmlResponse(StudioDocument $doc): Response
    {
        $safeBodyHtml = HtmlSanitizer::clean($doc->body_html);
        $html = view('studyo.pdf', ['doc' => $doc, 'settings' => $doc->page_settings_json ?? [], 'safeBodyHtml' => $safeBodyHtml])->render();
        $filename = Str::slug($doc->document_no.'-'.$doc->title).'.html';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Belgenin PDF kopyasını merkezi private `documents` arşivine kaydeder. */
    public function archiveToPrivateDocuments(StudioDocument $doc, User $user): Document
    {
        $pdfBytes = $this->toPdfBytes($doc);
        $path = 'documents/'.date('Y/m').'/'.Str::random(40).'.pdf';
        Storage::disk('local')->put($path, $pdfBytes);

        $archived = Document::create([
            'name' => $doc->document_no.' · '.$doc->title,
            'original_name' => Str::slug($doc->document_no.'-'.$doc->title).'.pdf',
            'path' => $path,
            'mime' => 'application/pdf',
            'extension' => 'pdf',
            'size' => strlen($pdfBytes),
            'current_version' => 1,
            'status' => 'aktif',
            'approval_status' => $doc->status === 'onaylandi' ? 'onaylandi' : 'onay_bekliyor',
            'module_key' => $doc->source_module ?: 'studyo',
            'uploaded_by' => $user->id,
            'description' => "Belge Stüdyosu'ndan arşivlendi (Sürüm v{$doc->current_version})",
        ]);

        $doc->update(['archived_document_id' => $archived->id]);

        return $archived;
    }

    private function htmlToWordXml(StudioDocument $doc): string
    {
        $esc = fn (string $t) => htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $out = '';

        if ($doc->header_text) {
            $out .= '<w:p><w:r><w:rPr><w:color w:val="64748B"/><w:sz w:val="18"/></w:rPr><w:t xml:space="preserve">'.$esc($doc->header_text).'</w:t></w:r></w:p>';
        }
        $out .= '<w:p><w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr><w:t xml:space="preserve">'.$esc($doc->title).'</w:t></w:r></w:p>';
        $out .= '<w:p><w:r><w:rPr><w:color w:val="64748B"/><w:sz w:val="20"/></w:rPr><w:t xml:space="preserve">'.$esc("Belge No: {$doc->document_no} · Tür: {$doc->doc_type_label} · Sürüm: v{$doc->current_version}").'</w:t></w:r></w:p>';

        $plain = html_entity_decode(
            preg_replace('/<(br|\/p|\/div|\/h[1-6]|\/li|\/tr)[^>]*>/i', "\n", (string) $doc->body_html) ?? '',
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
        $plain = strip_tags($plain);
        foreach (preg_split('/\r\n|\r|\n/', $plain) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $out .= '<w:p><w:r><w:rPr><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">'.$esc($line).'</w:t></w:r></w:p>';
        }

        if ($doc->footer_text) {
            $out .= '<w:p><w:r><w:rPr><w:color w:val="64748B"/><w:sz w:val="18"/></w:rPr><w:t xml:space="preserve">'.$esc($doc->footer_text).'</w:t></w:r></w:p>';
        }

        return $out;
    }

    /** @return array<int, array<int, string>> */
    private function extractTablesOrLines(StudioDocument $doc): array
    {
        $rows = [];
        if (preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', (string) $doc->body_html, $trMatches)) {
            foreach ($trMatches[1] as $tr) {
                if (preg_match_all('/<t[hd][^>]*>(.*?)<\/t[hd]>/is', $tr, $cellMatches)) {
                    $rows[] = array_map(fn ($c) => trim(html_entity_decode(strip_tags($c), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $cellMatches[1]);
                }
            }
        }
        if (! empty($rows)) {
            return $rows;
        }

        $rows[] = ['Belge No', 'Başlık', 'Tür', 'Sürüm', 'Durum'];
        $rows[] = [$doc->document_no, $doc->title, $doc->doc_type_label, 'v'.$doc->current_version, $doc->status_label];

        return $rows;
    }
}
