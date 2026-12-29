@extends('layouts.app')
@section('title', 'Belge Stüdyosu')
@section('breadcrumb')
    <li class="breadcrumb-item">Veri ve Belge</li>
    <li class="breadcrumb-item active">Belge Stüdyosu</li>
@endsection

@section('content')
<x-page-header title="Kurumsal Belge Stüdyosu" subtitle="Resmî yazılar, raporlar, tutanaklar, sertifikalar ve sözleşmeleri tasarlayın, düzenleyin, onaylayın ve PDF/DOCX/XLSX dışa aktarın." />

<div class="row g-3 mb-4">
    @can('document-studio.create')
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-file-earmark-plus me-1"></i>Yeni Belge Oluştur</div>
            <form method="POST" action="{{ route('studyo.store') }}" class="card-body row g-3">
                @csrf
                <div class="col-12">
                    <label class="form-label">Belge Başlığı *</label>
                    <input type="text" name="title" class="form-control" placeholder="Örn: 2026 Yılı TTO Faaliyet Raporu" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Belge Türü *</label>
                    <select name="doc_type" class="form-select" required>
                        @foreach($docTypes as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kurumsal Şablon (İsteğe Bağlı)</label>
                    <select name="template_id" class="form-select">
                        <option value="">Boş Belge</option>
                        @foreach($templates as $tpl)<option value="{{ $tpl->id }}">{{ $tpl->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-pencil-square"></i>Editörde Aç</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-database-fill-up me-1"></i>Mevcut Verilerden Otomatik Belge Oluştur</div>
            <form method="POST" action="{{ route('studyo.generate') }}" class="card-body row g-3">
                @csrf
                <div class="col-md-5">
                    <label class="form-label">Kaynak Modül</label>
                    <select name="source_module" id="studioSourceMod" class="form-select" required>
                        @if($sources['trainings']->isNotEmpty())<option value="egitim">Eğitim Raporu</option>@endif
                        @if($sources['participants']->isNotEmpty())<option value="katilimci">Katılım Belgesi</option>@endif
                        @if($sources['projects']->isNotEmpty())<option value="proje">Proje Raporu</option>@endif
                        @if($sources['assets']->isNotEmpty())<option value="demirbas">Demirbaş Raporu</option>@endif
                        @if($sources['personnel']->isNotEmpty())<option value="personel">Personel Görevlendirme</option>@endif
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Kayıt Seçimi</label>
                    <select name="source_record_id" id="studioSourceRec" class="form-select" required></select>
                </div>
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <small class="text-muted">Yalnızca yetkili olduğunuz modüllerin gerçek kayıtları listelenir.</small>
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-magic"></i>Otomatik Üret</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function(){
            const data = {
                egitim: @json($sources['trainings']->map(fn($x)=>['id'=>$x->id,'label'=>$x->code.' · '.$x->title])->values()),
                katilimci: @json($sources['participants']->map(fn($x)=>['id'=>$x->id,'label'=>$x->full_name.' ('.($x->training?->code ?? '').')'])->values()),
                proje: @json($sources['projects']->map(fn($x)=>['id'=>$x->id,'label'=>$x->project_no.' · '.$x->title])->values()),
                demirbas: @json($sources['assets']->map(fn($x)=>['id'=>$x->id,'label'=>$x->asset_no.' · '.$x->name])->values()),
                personel: @json($sources['personnel']->map(fn($x)=>['id'=>$x->id,'label'=>$x->first_name.' '.$x->last_name])->values()),
            };
            const modSel = document.getElementById('studioSourceMod');
            const recSel = document.getElementById('studioSourceRec');
            if (!modSel || !recSel) return;
            const fill = () => {
                const list = data[modSel.value] || [];
                recSel.innerHTML = list.map(i => `<option value="${i.id}">${i.label}</option>`).join('');
            };
            modSel.addEventListener('change', fill);
            fill();
        })();
    </script>
    @endcan
</div>

<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Belgelerim ve Kurumsal Belgeler</span>
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Belge no veya başlık…">
            <select name="doc_type" class="form-select form-select-sm"><option value="">Tüm türler</option>@foreach($docTypes as $k=>$v)<option value="{{ $k }}" @selected(request('doc_type')===$k)>{{ $v }}</option>@endforeach</select>
            <select name="status" class="form-select form-select-sm"><option value="">Tüm durumlar</option>@foreach($statuses as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select>
            <button class="btn btn-sm btn-primary" type="submit">Filtrele</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Belge No / Başlık</th><th>Tür</th><th>Sürüm</th><th>Hazırlayan</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse($documents as $d)
                <tr>
                    <td>
                        <a href="{{ route('studyo.edit', $d) }}" class="fw-semibold">{{ $d->document_no }} · {{ $d->title }}</a>
                        <div class="small text-muted">Güncelleme: {{ $d->updated_at->format('d.m.Y H:i') }}</div>
                    </td>
                    <td><x-badge tone="secondary">{{ $d->doc_type_label }}</x-badge></td>
                    <td><x-badge tone="info">v{{ $d->current_version }}</x-badge></td>
                    <td class="small">{{ $d->creator?->name ?? '—' }}</td>
                    <td>
                        @php($t = match($d->status){'onaylandi'=>'success','onay_bekliyor','incelemede'=>'warning','reddedildi'=>'danger',default=>'secondary'})
                        <x-badge :tone="$t">{{ $d->status_label }}</x-badge>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('studyo.edit', $d) }}" class="btn btn-sm btn-light">Aç / Düzenle</a>
                        @can('document-studio.export')
                            <a href="{{ route('studyo.export', [$d, 'pdf']) }}" class="btn btn-sm btn-light" title="PDF"><i class="bi bi-file-earmark-pdf text-danger"></i></a>
                            <a href="{{ route('studyo.export', [$d, 'docx']) }}" class="btn btn-sm btn-light" title="DOCX"><i class="bi bi-file-earmark-word text-primary"></i></a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-file-earmark-richtext" title="Henüz belge oluşturulmadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($documents->hasPages())<div class="card-footer">{{ $documents->links() }}</div>@endif
</div>

<div class="card">
    <div class="card-header fw-semibold">Kurumsal Şablon Kütüphanesi ({{ $templates->count() }})</div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($templates as $tpl)
                <div class="col-md-6 col-xl-4">
                    <div class="border rounded-2 p-3 h-100 d-flex flex-column justify-content-between" style="border-color: var(--border) !important;">
                        <div>
                            <div class="fw-semibold small">{{ $tpl->name }}</div>
                            <div class="small text-muted mt-1">{{ $tpl->description }}</div>
                        </div>
                        <div class="mt-2"><x-badge tone="secondary">{{ $docTypes[$tpl->doc_type] ?? $tpl->doc_type }}</x-badge></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
