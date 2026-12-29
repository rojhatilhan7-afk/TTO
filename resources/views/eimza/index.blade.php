@extends('layouts.app')
@section('title', 'E-İmza, Resmî Entegrasyonlar ve OCR Merkezi')
@section('breadcrumb')
    <li class="breadcrumb-item">Veri ve Belge</li>
    <li class="breadcrumb-item active">E-İmza & OCR</li>
@endsection

@section('content')
<x-page-header title="E-İmza, Resmî Entegrasyon Hazırlığı ve Belge OCR" subtitle="KEP, UETS, nitelikli e-imza adapter hazırlığı ve Türkçe OCR inceleme kuyruğu." />

<div class="row g-2 mb-4">
    @foreach($providers as $p)
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body py-2 px-3 d-flex justify-content-between align-items-center small">
                <span class="fw-medium">{{ $p['label'] }}</span>
                <x-badge :tone="$p['configured'] ? 'success' : 'warning'">{{ $p['configured'] ? 'Aktif' : 'Hazırlık / Kurulum Bekliyor' }}</x-badge>
            </div></div>
        </div>
    @endforeach
</div>

@can('eimza.create')
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold">Yeni E-İmza / Resmî Gönderim Hazırlık Talebi</div>
            <form method="POST" action="{{ route('eimza.store') }}" class="card-body row g-2">
                @csrf
                <div class="col-md-5">
                    <select name="studio_document_id" class="form-select form-select-sm" required>
                        <option value="">Stüdyo Belgesi seçin *</option>
                        @foreach($studioDocs as $sd)<option value="{{ $sd->id }}">{{ $sd->document_no }} · {{ $sd->title }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="provider" class="form-select form-select-sm">
                        <option value="eimza">e-İmza</option><option value="kep">KEP</option><option value="uets">UETS</option>
                    </select>
                </div>
                <div class="col-md-4"><input type="text" name="signer_name" class="form-control form-control-sm" placeholder="İmzacı Ad Soyad *" required></div>
                <div class="col-md-8"><input type="email" name="signer_email" class="form-control form-control-sm" placeholder="İmzacı E-Posta *" required></div>
                <div class="col-md-4"><button class="btn btn-primary btn-sm w-100" type="submit">Hazırlık Talebi Oluştur</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold">Belge OCR Çıkarımı Başlat</div>
            <form method="POST" action="{{ route('eimza.ocr.run') }}" class="card-body row g-2">
                @csrf
                <div class="col-8">
                    <select name="document_id" class="form-select form-select-sm" required>
                        <option value="">Onaylı Belge seçin *</option>
                        @foreach($documents as $d)<option value="{{ $d->id }}">{{ $d->name }} ({{ strtoupper($d->extension) }})</option>@endforeach
                    </select>
                </div>
                <div class="col-4"><button class="btn btn-light btn-sm w-100" type="submit">OCR Çalıştır</button></div>
                <div class="col-12 small text-muted">OCR çıktıları kullanıcı onayı olmadan kesin veri olarak kabul edilmez.</div>
            </form>
        </div>
    </div>
</div>
@endcan

<div class="card mb-4">
    <div class="card-header fw-semibold">E-İmza ve Resmî Gönderim Talepleri</div>
    <div class="table-responsive">
        <table class="table table-modern">
            <thead><tr><th>Talep No</th><th>Belge</th><th>Sağlayıcı</th><th>SHA-256 Özet</th><th>Durum</th></tr></thead>
            <tbody>
            @forelse($requests as $r)
                <tr>
                    <td class="small fw-semibold">{{ $r->request_no }}</td>
                    <td class="small">{{ $r->studioDocument?->document_no ?? '—' }} · {{ $r->studioDocument?->title ?? '—' }}</td>
                    <td><x-badge tone="secondary">{{ strtoupper($r->provider) }}</x-badge></td>
                    <td class="small font-monospace text-muted">{{ substr((string)$r->document_hash, 0, 16) }}…</td>
                    <td><x-badge tone="warning">{{ $r->status }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="bi-vector-pen" title="İmza talebi yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
