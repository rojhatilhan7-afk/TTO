@extends('layouts.app')
@section('title', 'Finans ve Bütçe Yönetimi')
@section('breadcrumb')
    <li class="breadcrumb-item">İdari Operasyon</li>
    <li class="breadcrumb-item active">Finans ve Bütçe</li>
@endsection

@section('content')
<x-page-header title="Finans ve Bütçe Yönetimi" subtitle="Kurumsal/birim/proje bütçeleri, gelir-gider takibi ve ters kayıt korumalı finansal onay akışı. (Resmî muhasebe yazılımı yerine kurumsal bütçe takibidir.)" />

<div class="row g-2 mb-4">
    <div class="col-6 col-md-3"><x-stat-card icon="bi-wallet2" label="Planlanan Bütçe" :value="number_format($stats['planned'], 2, ',', '.').' ₺'" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-arrow-down-left-circle" label="Onaylı Gelir" :value="number_format($stats['income'], 2, ',', '.').' ₺'" tone="success" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-arrow-up-right-circle" label="Onaylı Gider" :value="number_format($stats['expense'], 2, ',', '.').' ₺'" tone="warning" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-hourglass-split" label="Onay Bekleyen" :value="$stats['pending']" /></div>
</div>

@can('finans.create')
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold">Yeni Bütçe Tanımla</div>
            <form method="POST" action="{{ route('finans.budget.store') }}" class="card-body row g-2">
                @csrf
                <div class="col-8"><input type="text" name="title" class="form-control form-control-sm" placeholder="Bütçe başlığı *" required></div>
                <div class="col-4"><input type="number" name="fiscal_year" value="{{ now()->year }}" class="form-control form-control-sm" required></div>
                <div class="col-6">
                    <select name="scope_type" class="form-select form-select-sm">
                        <option value="kurumsal">Kurumsal</option><option value="birim">Birim</option>
                        <option value="proje">Proje</option><option value="egitim">Eğitim / Etkinlik</option>
                    </select>
                </div>
                <div class="col-6"><input type="text" name="planned_amount" class="form-control form-control-sm" placeholder="Planlanan Tutar (₺) *" required></div>
                <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Bütçe Oluştur</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold">Yeni Gelir / Gider Kaydı</div>
            <form method="POST" action="{{ route('finans.tx.store') }}" class="card-body row g-2">
                @csrf
                <div class="col-md-4">
                    <select name="budget_id" class="form-select form-select-sm">
                        <option value="">Bütçe seç (isteğe bağlı)</option>
                        @foreach($budgets as $b)<option value="{{ $b->id }}">{{ $b->code }} · {{ $b->title }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><select name="type" class="form-select form-select-sm"><option value="gider">Gider</option><option value="gelir">Gelir</option></select></div>
                <div class="col-md-3"><input type="text" name="category" class="form-control form-control-sm" placeholder="Kategori *" required></div>
                <div class="col-md-3"><input type="date" name="tx_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><input type="text" name="amount" class="form-control form-control-sm" placeholder="Tutar (₺) *" required></div>
                <div class="col-md-2"><input type="text" name="vat_rate" value="20" class="form-control form-control-sm" placeholder="KDV %"></div>
                <div class="col-md-4"><input type="text" name="supplier" class="form-control form-control-sm" placeholder="Tedarikçi / Kurum"></div>
                <div class="col-md-3"><button class="btn btn-primary btn-sm w-100" type="submit">Kaydet</button></div>
            </form>
        </div>
    </div>
</div>
@endcan

<div class="card">
    <div class="card-header fw-semibold">Finansal İşlemler</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>İşlem No / Tarih</th><th>Tür / Kategori</th><th>Bütçe</th><th class="text-end">Toplam (₺)</th><th>Durum</th><th class="text-end">Onay / Ters Kayıt</th></tr></thead>
            <tbody>
            @forelse($transactions as $tx)
                <tr>
                    <td class="small"><strong>{{ $tx->tx_no }}</strong><div class="text-muted">{{ $tx->tx_date->format('d.m.Y') }}</div></td>
                    <td class="small"><x-badge :tone="$tx->type==='gelir'?'success':'warning'">{{ strtoupper($tx->type) }}</x-badge> {{ $tx->category }}</td>
                    <td class="small text-muted">{{ $tx->budget?->code ?? '—' }}</td>
                    <td class="text-end fw-semibold small">{{ number_format((float) $tx->total_amount, 2, ',', '.') }} ₺</td>
                    <td><x-badge :tone="$tx->status==='onaylandi'?'success':($tx->status==='ters_kayit'?'danger':'secondary')">{{ $tx->status }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        @can('finans.approve')
                            @if($tx->status === 'onay_bekliyor')
                                <form method="POST" action="{{ route('finans.tx.approve', $tx) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success" type="submit">Onayla</button></form>
                            @elseif($tx->status === 'onaylandi')
                                <form method="POST" action="{{ route('finans.tx.reverse', $tx) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger" type="submit">Ters Kayıt</button></form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-cash-stack" title="Finansal kayıt yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
