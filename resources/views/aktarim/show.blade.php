@extends('layouts.app')
@section('title', $batch->batch_code.' · '.$batch->original_name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('aktarim.index') }}">Akıllı Veri Aktarımı</a></li>
    <li class="breadcrumb-item active">{{ $batch->batch_code }}</li>
@endsection

@section('content')
@php
    $step = match($batch->status) {
        'yuklendi' => 2,
        'analiz_edildi' => 4,
        'onay_bekliyor' => 6,
        'kuyrukta', 'isleniyor' => 8,
        default => 9,
    };
    $steps = [1=>'Yükleme', 2=>'Analiz', 3=>'Sayfa', 4=>'Eşleştirme', 5=>'Kalite', 6=>'Önizleme', 7=>'Onay', 8=>'Aktarım', 9=>'Sonuç'];
@endphp

<x-page-header :title="$batch->batch_code.' · '.$batch->original_name" :subtitle="strtoupper($batch->extension).' · '.number_format($batch->file_size / 1024, 1).' KB · Durum: '.$batch->status_label">
    <x-slot:actions>
        @if ($batch->error_rows > 0 || $batch->duplicate_rows > 0 || $batch->failed_count > 0)
            <a href="{{ route('aktarim.errors', $batch) }}" class="btn btn-light"><i class="bi bi-filetype-csv"></i>Hata Raporu</a>
        @endif
        @if ($batch->canRollback())
            @can('aktarim.rollback')
                <form method="POST" action="{{ route('aktarim.rollback', $batch) }}" data-confirm="Yalnızca bu aktarımla oluşturulan ve sonradan değiştirilmemiş kayıtlar silinecek. Devam edilsin mi?">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" data-no-lock><i class="bi bi-arrow-counterclockwise"></i>Kontrollü Geri Al</button>
                </form>
            @endcan
        @endif
    </x-slot:actions>
</x-page-header>

{{-- 9 Aşamalı İlerleme Çubuğu --}}
<div class="card mb-4">
    <div class="card-body py-2 px-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        @foreach ($steps as $num => $lbl)
            <span class="badge-soft {{ $num < $step ? 'tone-success' : ($num === $step ? 'tone-primary fw-bold' : 'tone-secondary') }}">
                {{ $num }}. {{ $lbl }}
            </span>
        @endforeach
    </div>
</div>

@if ($batch->last_error)
    <div class="alert alert-danger"><strong>Hata:</strong> {{ $batch->last_error }}</div>
@endif

{{-- Akıllı Öneri & Parser Uyarıları --}}
@if ($batch->detected_module && isset($modules[$batch->detected_module]))
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <i class="bi bi-stars me-1"></i>
            <strong>Akıllı Analiz Önerisi:</strong>
            Bu dosya <strong>{{ $batch->total_rows }} kayıt</strong> içeriyor (Başlık satırı: #{{ $batch->header_row_index ?? 1 }}).
            <strong>{{ $modules[$batch->detected_module]['label'] }}</strong> modülüne aktarılmasını öneriyoruz (%{{ $batch->detection_confidence }} güven).
            @if (! empty($batch->related_modules_json))
                <span class="ms-2 small">İlişkili modüller:
                    @foreach ($batch->related_modules_json as $rm)
                        <x-badge tone="secondary">{{ $modules[$rm]['label'] ?? $rm }}</x-badge>
                    @endforeach
                </span>
            @endif
        </div>
    </div>
@endif

@foreach ($batch->analysis_summary_json['warnings'] ?? [] as $warn)
    <div class="alert alert-warning py-2 small mb-3"><i class="bi bi-info-circle me-1"></i>{{ $warn }}</div>
@endforeach

@if ($batch->content_preview_text)
    <div class="card mb-4">
        <div class="card-header small fw-semibold"><i class="bi bi-file-earmark-text me-1"></i>Belgeden Çıkarılan Metin Önizlemesi</div>
        <div class="card-body"><pre class="mb-0 small text-muted" style="white-space: pre-wrap; max-height: 180px; overflow-y: auto;">{{ $batch->content_preview_text }}</pre></div>
    </div>
@endif

{{-- Veri Kalite Özeti --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md-3 col-xl"><x-stat-card icon="bi-list-ol" label="Toplam Satır" :value="$batch->total_rows" /></div>
    <div class="col-6 col-md-3 col-xl"><x-stat-card icon="bi-plus-circle" label="Yeni Kayıt" :value="$batch->new_rows" tone="success" /></div>
    <div class="col-6 col-md-3 col-xl"><x-stat-card icon="bi-arrow-repeat" label="Mevcut Eşleşen" :value="$batch->update_candidate_rows" tone="warning" /></div>
    <div class="col-6 col-md-3 col-xl"><x-stat-card icon="bi-exclamation-triangle" label="Hatalı / Eksik" :value="$batch->error_rows" tone="danger" /></div>
    <div class="col-6 col-md-3 col-xl"><x-stat-card icon="bi-files" label="Mükerrer" :value="$batch->duplicate_rows" tone="danger" /></div>
</div>

{{-- Sonuç Özeti (Aktarım Tamamlandıysa) --}}
@if (in_array($batch->status, ['tamamlandi', 'kismi_tamamlandi', 'geri_alindi'], true))
<div class="alert alert-{{ $batch->status === 'geri_alindi' ? 'warning' : 'success' }} d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <strong>Aktarım Sonuç Raporu:</strong>
        Eklenen: <strong>{{ $batch->imported_count }}</strong> ·
        Güncellenen: <strong>{{ $batch->updated_count }}</strong> ·
        Atlanan: <strong>{{ $batch->skipped_count }}</strong> ·
        Hatalı: <strong>{{ $batch->failed_count }}</strong>
        @if ($batch->rolled_back_at)<span class="ms-2">(Geri alındı: {{ $batch->rolled_back_at->format('d.m.Y H:i') }})</span>@endif
    </div>
    <a href="{{ route('rapor.index', ['tur' => 'aktarim_gecmisi']) }}" class="btn btn-sm btn-light">Aktarım Raporunu Aç</a>
</div>
@endif

{{-- Adım 3 & 4: Sayfa, Hedef Modül ve Akıllı Sütun Eşleştirme --}}
@if (in_array($batch->status, ['yuklendi', 'analiz_edildi', 'onay_bekliyor'], true))
@can('aktarim.upload')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Sayfa Seçimi ve Akıllı Sütun Eşleştirme</span>
        @if ($batch->detected_module)
            <x-badge tone="info">Tahmin: {{ $modules[$batch->detected_module]['label'] ?? $batch->detected_module }} (%{{ $batch->detection_confidence }})</x-badge>
        @else
            <x-badge tone="warning">Modül kesin belirlenemedi — lütfen seçin</x-badge>
        @endif
    </div>
    <form method="POST" action="{{ route('aktarim.analyze', $batch) }}" class="card-body">
        @csrf
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Hedef Modül *</label>
                <select name="target_module" class="form-select" required>
                    <option value="">Seçiniz…</option>
                    @foreach ($modules as $k => $m)
                        <option value="{{ $k }}" @selected($batch->target_module === $k)>{{ $m['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Çalışma Sayfası ({{ count($batch->sheets_json ?? []) }} sayfa)</label>
                <select name="selected_sheet" class="form-select">
                    @foreach ($batch->sheets_json ?? [] as $sh)
                        <option value="{{ $sh['name'] }}" @selected($batch->selected_sheet === $sh['name'])>{{ $sh['name'] }} ({{ $sh['rows'] }} satır, {{ $sh['columns'] }} sütun)</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kayıtlı Şablon Uygula</label>
                <select name="template_id" class="form-select">
                    <option value="">Şablon seçme</option>
                    @foreach ($templates as $tpl)
                        <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($targetDef)
        <div class="table-responsive mb-3 border rounded-2" style="border-color:var(--border) !important">
            <table class="table table-modern">
                <thead><tr><th>Sistem Alanı</th><th>Zorunlu</th><th>Excel Sütunu</th><th>Güven</th></tr></thead>
                <tbody>
                @foreach ($targetDef['fields'] as $fieldKey => $fDef)
                    @php($mappedHeader = $batch->mapping_json[$fieldKey] ?? null)
                    @php($conf = $batch->mapping_confidence_json[$fieldKey] ?? 0)
                    <tr>
                        <td class="fw-medium">{{ $fDef['label'] }} <code class="small text-muted">{{ $fieldKey }}</code></td>
                        <td>@if(! empty($fDef['required']))<x-badge tone="danger">Zorunlu</x-badge>@else<span class="text-muted small">Opsiyonel</span>@endif</td>
                        <td>
                            <select name="mapping[{{ $fieldKey }}]" class="form-select form-select-sm">
                                <option value="">— Eşleştirme yok —</option>
                                @foreach ($batch->headers_json ?? [] as $h)
                                    <option value="{{ $h }}" @selected($mappedHeader === $h)>{{ $h }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>@if($conf >= 80)<x-badge tone="success">%{{ $conf }}</x-badge>@elseif($conf > 0)<x-badge tone="warning">%{{ $conf }}</x-badge>@else<span class="text-muted small">—</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <div class="d-flex flex-wrap gap-2 align-items-center">
            @can('aktarim.templates')
                <input type="text" name="save_template_name" class="form-control form-control-sm" style="max-width:260px" placeholder="Eşleştirmeyi şablon olarak kaydet (isteğe bağlı)">
            @endcan
            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-arrow-repeat"></i>Eşleştirmeyi Uygula ve Önizle</button>
        </div>
    </form>
</div>
@endcan
@endif

{{-- Adım 6 & 7: 3 Gruplu Önizleme ve Kullanıcı Onayı --}}
@if ($batch->target_module)
<form method="POST" action="{{ route('aktarim.execute', $batch) }}" class="card">
    @csrf
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="nav nav-pills-shadcn">
            <a class="nav-link {{ $filterGroup === 'all' ? 'active' : '' }}" href="{{ route('aktarim.show', $batch) }}">Tümü ({{ $batch->total_rows }})</a>
            <a class="nav-link {{ $filterGroup === 'new' ? 'active' : '' }}" href="{{ route('aktarim.show', [$batch, 'grup' => 'new']) }}">1. Yeni ({{ $batch->new_rows }})</a>
            <a class="nav-link {{ $filterGroup === 'existing' ? 'active' : '' }}" href="{{ route('aktarim.show', [$batch, 'grup' => 'existing']) }}">2. Mevcut Eşleşen ({{ $batch->update_candidate_rows }})</a>
            <a class="nav-link {{ $filterGroup === 'issues' ? 'active' : '' }}" href="{{ route('aktarim.show', [$batch, 'grup' => 'issues']) }}">3. Hatalı / Mükerrer ({{ $batch->error_rows + $batch->duplicate_rows }})</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr>
                @if ($batch->status === 'onay_bekliyor')<th style="width:36px">Seç</th>@endif
                <th>Satır</th><th>Grup</th><th>Özet Değerler</th><th>Hatalar / Düzeltme Önerileri</th><th>Sonuç</th>
            </tr></thead>
            <tbody>
            @forelse ($items as $it)
                @php($gTone = match($it->classification){ 'new'=>'success', 'existing_match'=>'warning', default=>'danger' })
                @php($gLabel = match($it->classification){ 'new'=>'Yeni', 'existing_match'=>'Mevcut Eşleşen', 'duplicate'=>'Mükerrer', default=>'Hatalı' })
                <tr>
                    @if ($batch->status === 'onay_bekliyor')
                        <td>
                            @if (in_array($it->classification, ['new', 'existing_match'], true))
                                <input type="checkbox" class="form-check-input" name="selected_rows[]" value="{{ $it->row_number }}" checked>
                            @endif
                        </td>
                    @endif
                    <td class="text-muted">#{{ $it->row_number }}</td>
                    <td><x-badge :tone="$gTone">{{ $gLabel }}</x-badge></td>
                    <td class="small">
                        @foreach (array_slice(array_filter($it->normalized_data_json ?? [], fn($v) => $v !== null && $v !== ''), 0, 5) as $k => $v)
                            <span class="me-2"><strong>{{ $k }}:</strong> {{ \Illuminate\Support\Str::limit((string) $v, 35) }}</span>
                        @endforeach
                    </td>
                    <td class="small">
                        @foreach ($it->errors_json ?? [] as $err)<div class="text-danger"><i class="bi bi-x-circle me-1"></i>{{ $err }}</div>@endforeach
                        @foreach ($it->suggestions_json ?? [] as $sug)<div class="text-warning"><i class="bi bi-lightbulb me-1"></i>{{ $sug }}</div>@endforeach
                    </td>
                    <td><x-badge tone="secondary">{{ $it->action }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-table" title="Bu grupta satır bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($batch->status === 'onay_bekliyor')
    @can('aktarim.execute')
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="vstack gap-1">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="update_existing" value="1" id="updExisting">
                <label class="form-check-label small" for="updExisting">Mevcut kayıtlarla eşleşen satırları güncelle (işaretlenmezse mevcut kayıtlar korunur ve atlanır)</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="confirm_import" value="1" id="confirmImp" required>
                <label class="form-check-label small fw-semibold" for="confirmImp">Önizlemeyi ve kalite özetini inceledim, seçili kayıtların <strong>{{ $targetDef['label'] ?? '' }}</strong> modülüne aktarılmasını onaylıyorum.</label>
            </div>
        </div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i>Onayla ve Aktarımı Başlat</button>
    </div>
    @endcan
    @endif
</form>
@if ($items->hasPages())<div class="mt-3">{{ $items->links() }}</div>@endif
@endif
@endsection
