@extends('layouts.app')
@section('title', $doc->document_no.' · '.$doc->title)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('studyo.index') }}">Belge Stüdyosu</a></li>
    <li class="breadcrumb-item active">{{ $doc->document_no }}</li>
@endsection

@section('content')
@php($ps = $doc->page_settings_json ?? [])
<x-page-header :title="$doc->document_no.' · '.$doc->title" :subtitle="$doc->doc_type_label.' · Sürüm v'.$doc->current_version.' · Durum: '.$doc->status_label">
    <x-slot:actions>
        @can('document-studio.export')
            <div class="btn-group">
                <a href="{{ route('studyo.export', [$doc, 'pdf']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-pdf text-danger"></i>PDF</a>
                <a href="{{ route('studyo.export', [$doc, 'docx']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-word text-primary"></i>DOCX</a>
                <a href="{{ route('studyo.export', [$doc, 'xlsx']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel text-success"></i>XLSX</a>
                <a href="{{ route('studyo.export', [$doc, 'html']) }}" class="btn btn-light btn-sm"><i class="bi bi-filetype-html"></i>HTML</a>
                <button type="button" class="btn btn-light btn-sm" onclick="window.print()"><i class="bi bi-printer"></i>Yazdır</button>
            </div>
            <form method="POST" action="{{ route('studyo.archive', $doc) }}" class="d-inline">@csrf
                <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-archive"></i>Arşive Kaydet</button>
            </form>
        @endcan
        @can('document-studio.approve')
            @if(in_array($doc->status, ['taslak', 'incelemede', 'onay_bekliyor'], true))
                <form method="POST" action="{{ route('studyo.approve', $doc) }}" class="d-inline">@csrf
                    <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-check2-circle"></i>Onayla</button>
                </form>
            @endif
        @endcan
    </x-slot:actions>
</x-page-header>

@if($doc->rejection_reason)
    <div class="alert alert-danger py-2 small"><strong>Ret Gerekçesi:</strong> {{ $doc->rejection_reason }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-9">
        <form method="POST" action="{{ route('studyo.update', $doc) }}" id="studioEditorForm">
            @csrf @method('PUT')
            <div class="card mb-3">
                <div class="card-body row g-2">
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Belge Başlığı</label>
                        <input type="text" name="title" id="studioTitle" value="{{ old('title', $doc->title) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Belge Türü</label>
                        <select name="doc_type" class="form-select form-select-sm">
                            @foreach($docTypes as $k => $v)<option value="{{ $k }}" @selected($doc->doc_type === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Sayfa / Yön</label>
                        <select name="page_size" class="form-select form-select-sm">
                            <option value="a4" @selected(($ps['size'] ?? 'a4') === 'a4')>A4</option>
                            <option value="a5" @selected(($ps['size'] ?? '') === 'a5')>A5</option>
                            <option value="letter" @selected(($ps['size'] ?? '') === 'letter')>Letter</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Yönelim</label>
                        <select name="orientation" class="form-select form-select-sm">
                            <option value="portrait" @selected(($ps['orientation'] ?? 'portrait') === 'portrait')>Dikey</option>
                            <option value="landscape" @selected(($ps['orientation'] ?? '') === 'landscape')>Yatay</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="text" name="header_text" value="{{ $doc->header_text }}" class="form-control form-control-sm" placeholder="Üstbilgi metni">
                    </div>
                    <div class="col-md-5">
                        <input type="text" name="footer_text" value="{{ $doc->footer_text }}" class="form-control form-control-sm" placeholder="Altbilgi metni">
                    </div>
                    <div class="col-md-2 d-flex align-items-center">
                        <div class="form-check small">
                            <input type="checkbox" class="form-check-input" name="show_page_numbers" value="1" id="showPgNo" @checked($ps['show_page_numbers'] ?? true)>
                            <label class="form-check-label" for="showPgNo">Sayfa No</label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Profesyonel Word Benzeri Araç Çubuğu --}}
            <div class="card">
                <div class="card-header py-2 d-flex flex-wrap gap-1 align-items-center">
                    <select class="form-select form-select-sm w-auto" onchange="studioCmd('formatBlock', this.value); this.value='';">
                        <option value="">Stil</option>
                        <option value="H1">Başlık 1</option>
                        <option value="H2">Başlık 2</option>
                        <option value="H3">Başlık 3</option>
                        <option value="P">Paragraf</option>
                    </select>
                    <select class="form-select form-select-sm w-auto" onchange="studioCmd('fontName', this.value);">
                        <option value="DejaVu Sans">DejaVu Sans</option>
                        <option value="Arial">Arial</option>
                        <option value="Georgia">Georgia</option>
                        <option value="Times New Roman">Times New Roman</option>
                    </select>
                    <select class="form-select form-select-sm w-auto" onchange="studioCmd('fontSize', this.value);">
                        <option value="3">12pt</option>
                        <option value="2">10pt</option>
                        <option value="4">14pt</option>
                        <option value="5">18pt</option>
                        <option value="6">24pt</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('bold')" title="Kalın"><i class="bi bi-type-bold"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('italic')" title="İtalik"><i class="bi bi-type-italic"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('underline')" title="Altı Çizili"><i class="bi bi-type-underline"></i></button>
                    <input type="color" class="form-control form-control-color form-control-sm" style="width:32px" title="Metin Rengi" onchange="studioCmd('foreColor', this.value)">
                    <input type="color" value="#fef08a" class="form-control form-control-color form-control-sm" style="width:32px" title="Vurgulama" onchange="studioCmd('hiliteColor', this.value)">
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('justifyLeft')" title="Sola Hizala"><i class="bi bi-text-left"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('justifyCenter')" title="Ortala"><i class="bi bi-text-center"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('justifyRight')" title="Sağa Hizala"><i class="bi bi-text-right"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('insertUnorderedList')" title="Madde İşareti"><i class="bi bi-list-ul"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('insertOrderedList')" title="Numaralandırma"><i class="bi bi-list-ol"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioInsertTable()" title="Tablo Ekle"><i class="bi bi-table"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioInsertSignature()" title="İmza Alanı Ekle"><i class="bi bi-pen"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioInsertDateDoc()" title="Tarih ve Belge No Ekle"><i class="bi bi-calendar-date"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioInsertToc()" title="İçindekiler Oluştur"><i class="bi bi-list-nested"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioInsertPageBreak()" title="Sayfa Sonu"><i class="bi bi-file-break"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('undo')" title="Geri Al"><i class="bi bi-arrow-counterclockwise"></i></button>
                    <button type="button" class="btn btn-sm btn-light" onclick="studioCmd('redo')" title="Yinele"><i class="bi bi-arrow-clockwise"></i></button>
                </div>

                <div class="card-body p-4" style="background: var(--bg);">
                    @php($sanitizedBodyHtml = \App\Services\Studio\HtmlSanitizer::clean($doc->body_html))
                    <div id="studioCanvas" contenteditable="true" class="bg-white text-dark shadow-sm mx-auto p-5 rounded-1" style="min-height: 620px; max-width: 820px; line-height: 1.65; outline: none; border: 1px solid var(--border);">{!! $sanitizedBodyHtml !!}</div>
                    <textarea name="body_html" id="studioBodyInput" class="d-none">{{ $sanitizedBodyHtml }}</textarea>
                </div>

                <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex gap-2 align-items-center">
                        <input type="text" name="change_note" class="form-control form-control-sm" style="max-width:260px" placeholder="Değişiklik notu (isteğe bağlı)">
                        <select name="status" class="form-select form-select-sm w-auto">
                            <option value="taslak" @selected($doc->status==='taslak')>Taslak</option>
                            <option value="incelemede" @selected($doc->status==='incelemede')>İncelemede</option>
                            <option value="onay_bekliyor" @selected($doc->status==='onay_bekliyor')>Onaya Gönder</option>
                            <option value="arsivlendi" @selected($doc->status==='arsivlendi')>Arşivlendi</option>
                        </select>
                        <small id="autosaveStatus" class="text-muted"></small>
                    </div>
                    @can('document-studio.edit')
                        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-save"></i>Yeni Sürüm Olarak Kaydet</button>
                    @endcan
                </div>
            </div>
        </form>
    </div>

    {{-- Sürüm Geçmişi & Yaşam Döngüsü --}}
    <div class="col-lg-3">
        <div class="card mb-3">
            <div class="card-header fw-semibold small">Belge Sürüm Geçmişi ({{ $doc->versions->count() }})</div>
            <div class="list-group list-group-flush">
                @foreach($doc->versions as $v)
                    <div class="list-group-item py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold small">v{{ $v->version }}</span>
                            <small class="text-muted">{{ $v->created_at?->format('d.m.Y H:i') }}</small>
                        </div>
                        <div class="small text-muted">{{ $v->change_note ?: 'Güncelleme' }}</div>
                        @if($v->version !== $doc->current_version)
                            @can('document-studio.edit')
                            <form method="POST" action="{{ route('studyo.restore', [$doc, $v]) }}" class="mt-1">@csrf
                                <button class="btn btn-sm btn-link p-0 small" type="submit">Bu sürüme dön</button>
                            </form>
                            @endcan
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        @can('document-studio.approve')
        @if(in_array($doc->status, ['incelemede', 'onay_bekliyor'], true))
        <div class="card">
            <div class="card-header fw-semibold small text-danger">Belgeyi Reddet</div>
            <form method="POST" action="{{ route('studyo.reject', $doc) }}" class="card-body">
                @csrf
                <textarea name="rejection_reason" rows="2" class="form-control form-control-sm mb-2" placeholder="Ret gerekçesi (zorunlu)…" required></textarea>
                <button class="btn btn-outline-danger btn-sm w-100" type="submit">Reddet</button>
            </form>
        </div>
        @endif
        @endcan
    </div>
</div>

<script>
const canvas = document.getElementById('studioCanvas');
const hidden = document.getElementById('studioBodyInput');
const form = document.getElementById('studioEditorForm');

function studioCmd(cmd, val = null) { canvas.focus(); document.execCommand(cmd, false, val); }
function studioInsertTable() {
    studioCmd('insertHTML', '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;margin:12px 0;"><thead><tr><th>Başlık 1</th><th>Başlık 2</th><th>Başlık 3</th></tr></thead><tbody><tr><td>Veri 1</td><td>Veri 2</td><td>Veri 3</td></tr></tbody></table>');
}
function studioInsertSignature() {
    studioCmd('insertHTML', '<div style="margin-top:32px;text-align:right;"><p><strong>{{ auth()->user()->name }}</strong><br>İmza / Tarih: {{ now()->format("d.m.Y") }}</p></div>');
}
function studioInsertDateDoc() {
    studioCmd('insertHTML', '<p><strong>Belge No:</strong> {{ $doc->document_no }} · <strong>Tarih:</strong> {{ now()->format("d.m.Y") }}</p>');
}
function studioInsertPageBreak() {
    studioCmd('insertHTML', '<div style="page-break-after:always;border-top:1px dashed #94a3b8;margin:20px 0;text-align:center;font-size:11px;color:#64748b;">— Sayfa Sonu —</div>');
}
function studioInsertToc() {
    const hs = Array.from(canvas.querySelectorAll('h1,h2,h3')).map(h => `<li>${h.textContent}</li>`).join('');
    studioCmd('insertHTML', `<div style="border:1px solid #cbd5e1;padding:10px;margin:10px 0;"><strong>İçindekiler</strong><ol>${hs || '<li>Başlık bulunamadı</li>'}</ol></div>`);
}

form?.addEventListener('submit', () => { hidden.value = canvas.innerHTML; });

// 20 saniyede bir otomatik taslak kaydı
@can('document-studio.edit')
setInterval(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    fetch('{{ route("studyo.autosave", $doc) }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        body: JSON.stringify({ title: document.getElementById('studioTitle')?.value, body_html: canvas.innerHTML }),
    }).then(r => r.json()).then(res => {
        const el = document.getElementById('autosaveStatus');
        if (el && res.saved) el.textContent = 'Otomatik kaydedildi (' + res.at + ')';
    }).catch(() => {});
}, 20000);
@endcan
</script>
@endsection
