@extends('layouts.app')
@section('title', 'Depolar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stok.index') }}">Stok Yönetimi</a></li>
    <li class="breadcrumb-item active">Depolar</li>
@endsection
@section('content')
<x-page-header title="Depolar" subtitle="Stokların tutulduğu fiziksel ve mantıksal depoları yönetin.">
    <x-slot:actions>
        <a href="{{ route('stok.index') }}" class="btn btn-light"><i class="bi bi-box-seam me-1"></i>Ürünlere Dön</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="@can('stok.create') col-lg-8 @else col-12 @endcan">
        <div class="card">
            <form method="GET" class="filter-bar">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Depo adı, kodu veya konumu ara…">
                <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
            </form>
            <div class="table-responsive">
                <table class="table table-modern table-hover">
                    <thead>
                        <tr>
                            <th>Depo</th>
                            <th>Konum</th>
                            <th class="text-end">Ürün Çeşidi</th>
                            <th class="text-end">Toplam Miktar</th>
                            <th>Durum</th>
                            <th class="text-end">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($warehouses as $w)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $w->name }}</div>
                                <small class="text-muted"><code>{{ $w->code }}</code></small>
                            </td>
                            <td class="small">{{ $w->location ?: '—' }}</td>
                            <td class="text-end">{{ $w->item_count }}</td>
                            <td class="text-end text-nowrap">{{ number_format((float) ($w->total_quantity ?? 0), 2, ',', '.') }}</td>
                            <td>
                                @if ($w->is_active)
                                    <x-badge tone="success">Aktif</x-badge>
                                @else
                                    <x-badge tone="secondary">Pasif</x-badge>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @can('stok.update')
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="modal" data-bs-target="#editWarehouse{{ $w->id }}" title="Düzenle"><i class="bi bi-pencil"></i></button>
                                @endcan
                                @can('stok.delete')
                                    <x-delete-form :action="route('stok.depolar.destroy', $w)" message="Depo silinecek: {{ $w->name }}" />
                                @endcan
                            </td>
                        </tr>

                        @can('stok.update')
                        <div class="modal fade" id="editWarehouse{{ $w->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('stok.depolar.update', $w) }}" class="modal-content">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h6 class="modal-title">Depoyu Düzenle: {{ $w->name }}</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body row g-3">
                                        <div class="col-12">
                                            <label class="form-label">Depo Adı <span class="text-danger">*</span></label>
                                            <input type="text" name="name" value="{{ $w->name }}" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Depo Kodu <span class="text-danger">*</span></label>
                                            <input type="text" name="code" value="{{ $w->code }}" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Durum</label>
                                            <select name="is_active" class="form-select">
                                                <option value="1" @selected($w->is_active)>Aktif</option>
                                                <option value="0" @selected(! $w->is_active)>Pasif</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Konum</label>
                                            <input type="text" name="location" value="{{ $w->location }}" class="form-control">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Açıklama</label>
                                            <textarea name="description" class="form-control" rows="2">{{ $w->description }}</textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Güncelle</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        @endcan
                    @empty
                        <tr><td colspan="6"><x-empty icon="bi-building" title="Depo bulunamadı" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($warehouses->hasPages())
                <div class="card-footer">{{ $warehouses->links() }}</div>
            @endif
        </div>
    </div>

    @can('stok.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold">Yeni Depo Ekle</div>
            <form method="POST" action="{{ route('stok.depolar.store') }}" class="card-body row g-3">
                @csrf
                <x-field name="name" label="Depo Adı" placeholder="Örn: Ana Depo" required col="col-12" />
                <x-field name="code" label="Depo Kodu" placeholder="Örn: DEP-01" required col="col-12" />
                <x-field name="location" label="Konum" placeholder="Bina / Kat / Oda" col="col-12" />
                <x-field name="description" type="textarea" label="Açıklama" rows="2" col="col-12" />
                <x-field name="is_active" type="checkbox" label="Aktif depo" :value="1" col="col-12" />
                <div class="col-12">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Depo Oluştur</button>
                </div>
            </form>
        </div>
    </div>
    @endcan
</div>
@endsection
