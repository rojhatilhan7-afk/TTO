@extends('layouts.app')
@section('title', 'Stok Hareketleri')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stok.index') }}">Stok Yönetimi</a></li>
    <li class="breadcrumb-item active">Stok Hareketleri</li>
@endsection
@section('content')
<x-page-header title="Stok Hareketleri" subtitle="Tüm giriş, çıkış, transfer, sayım ve düzeltme hareketlerinin değiştirilemez geçmişi.">
    <x-slot:actions>
        <a href="{{ route('stok.index') }}" class="btn btn-light"><i class="bi bi-box-seam me-1"></i>Ürünlere Dön</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Ürün, referans veya not ara…">
        <select name="stock_item_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm ürünler</option>
            @foreach ($items as $it)
                <option value="{{ $it->id }}" @selected((string) request('stock_item_id') === (string) $it->id)>{{ $it->code }} · {{ $it->name }}</option>
            @endforeach
        </select>
        <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm depolar</option>
            @foreach ($warehouses as $w)
                <option value="{{ $w->id }}" @selected((string) request('warehouse_id') === (string) $w->id)>{{ $w->name }}</option>
            @endforeach
        </select>
        <select name="type" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm türler</option>
            @foreach ($types as $k => $v)
                <option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" title="Başlangıç tarihi">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" title="Bitiş tarihi">
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'stock_item_id', 'warehouse_id', 'type', 'date_from', 'date_to']))
            <a href="{{ route('stok.hareketler') }}" class="btn btn-light"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Ürün</th>
                    <th>Tür</th>
                    <th>Depo</th>
                    <th class="text-end">Miktar</th>
                    <th class="text-end">Önce → Sonra</th>
                    <th>Referans / Not</th>
                    <th>Kullanıcı</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="text-nowrap small text-muted">{{ $m->created_at?->format('d.m.Y H:i') }}</td>
                    <td>
                        @if ($m->stockItem)
                            <a href="{{ route('stok.show', $m->stockItem) }}" class="fw-semibold text-decoration-none">{{ $m->stockItem->name }}</a>
                            <div class="small text-muted"><code>{{ $m->stockItem->code }}</code></div>
                        @else
                            —
                        @endif
                    </td>
                    <td><x-badge :tone="$m->type_tone">{{ $m->type_label }}</x-badge></td>
                    <td class="small">
                        {{ $m->warehouse?->name ?? '—' }}
                        @if ($m->toWarehouse)
                            <i class="bi bi-arrow-right mx-1 text-muted"></i>{{ $m->toWarehouse->name }}
                        @endif
                    </td>
                    <td class="text-end text-nowrap fw-semibold">{{ number_format((float) $m->quantity, 2, ',', '.') }} {{ $m->stockItem?->unit }}</td>
                    <td class="text-end text-nowrap small text-muted">{{ number_format((float) $m->quantity_before, 2, ',', '.') }} → {{ number_format((float) $m->quantity_after, 2, ',', '.') }}</td>
                    <td class="small">
                        @if ($m->reference)<div class="fw-semibold">{{ $m->reference }}</div>@endif
                        <div class="text-muted">{{ $m->note ?: ($m->reference ? '' : '—') }}</div>
                    </td>
                    <td class="small">{{ $m->user?->name ?? 'Sistem' }}</td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="bi-arrow-left-right" title="Stok hareketi bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($movements->hasPages())
        <div class="card-footer">{{ $movements->links() }}</div>
    @endif
</div>
@endsection
