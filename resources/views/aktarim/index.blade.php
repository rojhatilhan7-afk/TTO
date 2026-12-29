@extends('layouts.app')
@section('title', 'Akıllı Excel ve Veri Aktarımı')
@section('breadcrumb')
    <li class="breadcrumb-item">Veri ve Belge</li>
    <li class="breadcrumb-item active">Akıllı Veri Aktarımı</li>
@endsection

@section('content')
<x-page-header title="Merkezi Akıllı Veri Aktarımı ve Belge Analizi" subtitle="Excel, CSV, Word, PDF, PowerPoint ve metin belgelerini tek merkezden analiz edin, doğru modüle eşleştirin ve onaylayarak aktarın." />

<div class="row g-3 mb-4">
    @can('aktarim.upload')
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Adım 1 — Dosya Seçimi ve Yükleme</span>
                <span class="small text-muted">12 TTO Modülü Desteklenir</span>
            </div>
            <form method="POST" action="{{ route('aktarim.upload') }}" enctype="multipart/form-data" class="card-body">
                @csrf
                <div id="smartDropZone" class="border border-2 border-dashed rounded-3 p-4 text-center mb-3" style="border-color: var(--border) !important; cursor: pointer;">
                    <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-1"></i>
                    <div class="fw-semibold small">Dosyayı buraya sürükleyip bırakın veya seçmek için tıklayın</div>
                    <div class="small text-muted mt-1" id="smartFileLabel">XLSX, XLS, CSV, TSV, ODS, JSON, XML · DOCX, PDF, PPTX, TXT, MD, RTF · PNG/JPG/TIFF (Maks. 25 MB)</div>
                    <input type="file" id="smartFileInput" name="file" accept=".xlsx,.xls,.csv,.tsv,.ods,.json,.xml,.docx,.pptx,.pdf,.txt,.md,.rtf,.png,.jpg,.jpeg,.tiff" class="form-control mt-2 @error('file') is-invalid @enderror" required>
                    @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="row g-3 align-items-end">
                    <div class="col-md-7">
                        <label class="form-label">Hedef Modül (İsteğe Bağlı)</label>
                        <select name="target_module" class="form-select">
                            <option value="">Otomatik Tahmin Et (Önerilen)</option>
                            @foreach ($modules as $k => $m)
                                <option value="{{ $k }}" @selected($preferredModule === $k)>{{ $m['label'] }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Sistem dosya içeriğini ve başlıklarını analiz ederek en uygun modülü önerir.</div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <button class="btn btn-primary w-100" type="submit"><i class="bi bi-cpu"></i>Yükle ve Analiz Et</button>
                    </div>
                </div>
                <div class="mt-2 small text-muted">
                    <i class="bi bi-shield-check me-1"></i>MIME, uzantı, ZIP bomb, SHA-256 mükerrer dosya ve formül enjeksiyonu kontrolleri otomatik uygulanır.
                </div>
            </form>
        </div>
    </div>
    <script>
        (function(){
            const dz = document.getElementById('smartDropZone');
            const inp = document.getElementById('smartFileInput');
            const lbl = document.getElementById('smartFileLabel');
            if (!dz || !inp) return;
            dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('bg-light'); });
            dz.addEventListener('dragleave', () => dz.classList.remove('bg-light'));
            dz.addEventListener('drop', e => {
                e.preventDefault(); dz.classList.remove('bg-light');
                if (e.dataTransfer.files.length) { inp.files = e.dataTransfer.files; lbl.textContent = 'Seçilen dosya: ' + e.dataTransfer.files[0].name; }
            });
            inp.addEventListener('change', () => { if (inp.files.length) lbl.textContent = 'Seçilen dosya: ' + inp.files[0].name; });
        })();
    </script>
    @endcan

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Kayıtlı Sütun Eşleştirme Şablonları ({{ $templates->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse ($templates as $tpl)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium small">{{ $tpl->name }}</div>
                            <small class="text-muted">{{ $modules[$tpl->target_module]['label'] ?? $tpl->target_module }}</small>
                        </div>
                        <x-badge tone="secondary">{{ count(array_filter($tpl->mapping_json ?? [])) }} alan</x-badge>
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-layout-three-columns" title="Kayıtlı şablon yok" text="Eşleştirme adımında şablon adı girerek kaydedebilirsiniz." /></div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Dosya İşleme ve Aktarım Geçmişi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Kod / Dosya</th><th>Hedef Modül</th><th>Yükleyen</th><th>Okunan</th><th>Eklenen / Güncellenen</th><th>Hatalı</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($batches as $b)
                <tr>
                    <td>
                        <a href="{{ route('aktarim.show', $b) }}" class="fw-semibold">{{ $b->batch_code }}</a>
                        <div class="small text-muted">{{ $b->original_name }} ({{ strtoupper($b->extension) }})</div>
                    </td>
                    <td><x-badge tone="secondary">{{ $modules[$b->target_module]['label'] ?? ($b->target_module ?: 'Belirlenmedi') }}</x-badge></td>
                    <td class="small">{{ $b->user?->name ?? '—' }}<div class="text-muted">{{ $b->created_at->format('d.m.Y H:i') }}</div></td>
                    <td>{{ $b->total_rows }}</td>
                    <td class="small"><span class="text-success fw-semibold">+{{ $b->imported_count }}</span> / <span class="text-info">{{ $b->updated_count }}</span></td>
                    <td>@if($b->failed_count + $b->error_rows > 0)<x-badge tone="danger">{{ $b->failed_count ?: $b->error_rows }}</x-badge>@else 0 @endif</td>
                    <td>
                        @php($tone = match($b->status){ 'tamamlandi'=>'success', 'kismi_tamamlandi','onay_bekliyor','kuyrukta'=>'warning', 'basarisiz'=>'danger', default=>'secondary' })
                        <x-badge :tone="$tone">{{ $b->status_label }}</x-badge>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('aktarim.show', $b) }}" class="btn btn-sm btn-light">İncele</a>
                        @if ($b->error_rows > 0 || $b->failed_count > 0)
                            <a href="{{ route('aktarim.errors', $b) }}" class="btn btn-sm btn-light" title="Hata Raporu CSV"><i class="bi bi-filetype-csv"></i></a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="bi-file-earmark-spreadsheet" title="Henüz aktarım yapılmadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($batches->hasPages())<div class="card-footer">{{ $batches->links() }}</div>@endif
</div>
@endsection
