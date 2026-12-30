<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $doc->document_no }} — {{ $doc->title }}</title>
    <style>
        @page { margin: {{ (int) ($settings['margin_mm'] ?? 20) }}mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #0f172a; line-height: 1.55; }
        .doc-header { border-bottom: 1px solid #cbd5e1; padding-bottom: 6px; margin-bottom: 18px; font-size: 9pt; color: #64748b; }
        .doc-footer { border-top: 1px solid #cbd5e1; padding-top: 6px; margin-top: 24px; font-size: 8.5pt; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        h1 { font-size: 16pt; margin: 0 0 10px; }
        h2 { font-size: 13pt; margin: 14px 0 8px; }
    </style>
</head>
<body>
    @if($doc->header_text)
        <div class="doc-header">{{ $doc->header_text }}</div>
    @endif
    <div class="doc-body">{!! $safeBodyHtml ?? \App\Services\Studio\HtmlSanitizer::clean($doc->body_html) !!}</div>
    @if($doc->footer_text)
        <div class="doc-footer">{{ $doc->footer_text }} · Belge No: {{ $doc->document_no }} · Sürüm v{{ $doc->current_version }}</div>
    @endif
</body>
</html>
