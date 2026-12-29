@extends('layouts.app')
@section('title', 'Stok Yönetimi')
@section('content')
<x-page-header title="Stok Yönetimi" subtitle="Depolardaki stok ürünlerini, miktarları ve kritik seviyeleri takip edin.">
    <x-slot:actions>
        <a href="{{ route('stok.hareketler') }}" class="btn btn-light"><i class="bi bi-arrow-left-right me-1"></i>Hareketler</a>
        <a href="{{ route('stok.depolar.index') }}" class="btn btn-light"><i class="bi bi-building me-1"></i>Depolar</a>
        @can('stok.create')
            <a href="{{ route('stok.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Ürün</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-box-seam" label="Toplam Ürün" :value="$stats['total_items']" tone="primary" :hint="$stats['active_items'].' aktif'" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-exclamation-triangle" label="Kritik Stok" :value="$stats['critical_count']" :tone="$stats['critical_count'] > 0 ? 'danger' : 'success'" :href="route('stok.index', ['critical' => 1])" hint="Minimum seviye altı" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-currency-exchange" label="Toplam Stok Değeri" :value="number_format($stats['total_value'], 2, ',', '.').' ₺'" tone="info" hint="KDV dahil (aktif ürünler)" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-building" label="Aktif Depo" :value="$stats['warehouse_count']" tone="secondary" :href="route('stok.depolar.index')" />
    </div>
</div>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Ürün adı, kodu, barkod, marka ara…">
        <select name="category" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm kategoriler</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm depolar</option>
            @foreach ($warehouses as $w)
                <option value="{{ $w->id }}" @selected((string) request('warehouse_id') === (string) $w->id)>{{ $w->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm durumlar</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="pasif" @selected(request('status') === 'pasif')>Pasif</option>
        </select>
        <div class="form-check d-flex align-items-center gap-1 ms-1 mb-0">
            <input class="form-check-input" type="checkbox" name="critical" value="1" id="f_critical" @checked(request()->boolean('critical')) onchange="this.form.submit()">
            <label class="form-check-label small text-nowrap" for="f_critical">Sadece kritik</label>
        </div>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'category', 'warehouse_id', 'status', 'critical']))
            <a href="{{ route('stok.index') }}" class="btn btn-light" title="Filtreleri temizle"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Kategori</th>
                    <th class="text-end">Mevcut Miktar</th>
                    <th class="text-end">Birim Fiyat</th>
                    <th class="text-end">Toplam Değer</th>
                    <th>Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>
                        <a href="{{ route('stok.show', $item) }}" class="fw-semibold text-decoration-none">{{ $item->name }}</a>
                        <div class="small text-muted">
                            <code>{{ $item->code }}</code>
                            @if ($item->barcode) · {{ $item->barcode }} @endif
                            @if ($item->brand) · {{ $item->brand }} {{ $item->model }} @endif
                        </div>
                    </td>
                    <td>{{ $item->category ?: '—' }}</td>
                    <td class="text-end text-nowrap">
                        <span class="fw-semibold">{{ number_format((float) $item->quantity, 2, ',', '.') }}</span>
                        <span class="text-muted small">{{ $item->unit }}</span>
                        @if ($item->is_critical)
                            <div><x-badge tone="danger">Kritik (Min: {{ number_format((float) $item->min_stock, 2, ',', '.') }})</x-badge></div>
                        @elseif ((float) $item->min_stock > 0)
                            <div class="small text-muted">Min: {{ number_format((float) $item->min_stock, 2, ',', '.') }}</div>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        {{ number_format((float) $item->unit_price, 2, ',', '.') }} ₺
                        <div class="small text-muted">KDV %{{ number_format((float) $item->vat_rate, 0) }}</div>
                    </td>
                    <td class="text-end text-nowrap fw-semibold">
                        {{ number_format($item->total_value, 2, ',', '.') }} ₺
                    </td>
                    <td>
                        @if ($item->is_active)
                            <x-badge tone="success">Aktif</x-badge>
                        @else
                            <x-badge tone="secondary">Pasif</x-badge>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('stok.show', $item) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Detay ve Hareketler"><i class="bi bi-eye"></i></a>
                        @can('stok.update')
                            <a href="{{ route('stok.edit', $item) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                        @endcan
                        @can('stok.delete')
                            <x-delete-form :action="route('stok.destroy', $item)" message="Stok ürünü silinecek: {{ $item->name }}" />
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-box-seam" title="Stok ürünü bulunamadı" text="Filtreleri değiştirin veya yeni bir stok ürünü ekleyin." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="card-footer">{{ $items->links() }}</div>
    @endif
</div>
@endsection
