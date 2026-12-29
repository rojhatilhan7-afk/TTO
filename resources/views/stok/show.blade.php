@extends('layouts.app')
@section('title', $item->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stok.index') }}">Stok Yönetimi</a></li>
    <li class="breadcrumb-item active">{{ $item->code }}</li>
@endsection
@section('content')
<x-page-header :title="$item->name" :subtitle="$item->code.($item->category ? ' · '.$item->category : '')">
    <x-slot:actions>
        @can('stok.update')
            <a href="{{ route('stok.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i>Düzenle</a>
        @endcan
        @can('stok.delete')
            <x-delete-form :action="route('stok.destroy', $item)" message="Stok ürünü silinecek: {{ $item->name }}" label="Sil" class="btn btn-outline-danger" />
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-boxes" label="Toplam Miktar" :value="number_format((float) $item->quantity, 2, ',', '.').' '.$item->unit" :tone="$item->is_critical ? 'danger' : 'primary'" :hint="$item->is_critical ? 'Kritik seviyenin altında!' : 'Min: '.number_format((float) $item->min_stock, 2, ',', '.')" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-tag" label="Birim Fiyat" :value="number_format((float) $item->unit_price, 2, ',', '.').' ₺'" tone="secondary" :hint="'KDV %'.number_format((float) $item->vat_rate, 0)" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-cash-stack" label="Toplam Değer" :value="number_format($item->total_value, 2, ',', '.').' ₺'" tone="info" hint="KDV dahil" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-building" label="Depo Sayısı" :value="$item->levels->where('quantity', '>', 0)->count()" tone="success" hint="Stok bulunan depo" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        {{-- Ürün Detayları --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Ürün Bilgileri</span>
                @if ($item->is_active)
                    <x-badge tone="success">Aktif</x-badge>
                @else
                    <x-badge tone="secondary">Pasif</x-badge>
                @endif
            </div>
            <div class="card-body">
                <dl class="meta-list mb-0">
                    <dt>Ürün Kodu</dt><dd><code>{{ $item->code }}</code></dd>
                    <dt>Barkod</dt><dd>{{ $item->barcode ?: '—' }}</dd>
                    <dt>Kategori</dt><dd>{{ $item->category ?: '—' }}</dd>
                    <dt>Marka / Model</dt><dd>{{ trim(($item->brand ?? '').' '.($item->model ?? '')) ?: '—' }}</dd>
                    <dt>Tedarikçi</dt><dd>{{ $item->supplier ?: '—' }}</dd>
                    <dt>Min / Max Stok</dt><dd>{{ number_format((float) $item->min_stock, 2, ',', '.') }} / {{ $item->max_stock !== null ? number_format((float) $item->max_stock, 2, ',', '.') : '—' }} {{ $item->unit }}</dd>
                </dl>
                @if ($item->description)
                    <hr>
                    <div class="small text-muted">{{ $item->description }}</div>
                @endif
            </div>
        </div>

        {{-- Depo Seviyeleri --}}
        <div class="card">
            <div class="card-header fw-semibold">Depo Bazlı Stok Seviyeleri</div>
            <div class="table-responsive">
                <table class="table table-modern mb-0">
                    <thead><tr><th>Depo</th><th class="text-end">Miktar</th></tr></thead>
                    <tbody>
                    @forelse ($item->levels as $lvl)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $lvl->warehouse?->name ?? '—' }}</div>
                                <small class="text-muted">{{ $lvl->warehouse?->code }}</small>
                            </td>
                            <td class="text-end fw-semibold text-nowrap">{{ number_format((float) $lvl->quantity, 2, ',', '.') }} {{ $item->unit }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2"><x-empty icon="bi-building" title="Depo kaydı yok" text="Stok hareketi yapıldığında depo seviyeleri burada görünür." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        {{-- Hızlı Stok Hareketi --}}
        @can('stok.move')
        <div class="card mb-4">
            <div class="card-header fw-semibold">Hızlı Stok Hareketi</div>
            <div class="card-body">
                @if ($warehouses->isEmpty())
                    <x-empty icon="bi-building" title="Aktif depo bulunamadı" text="Hareket yapabilmek için önce bir depo ekleyin." />
                @else
                    <ul class="nav nav-pills mb-3 gap-1" role="tablist">
                        <li class="nav-item"><button class="nav-link active btn-sm" data-bs-toggle="pill" data-bs-target="#tab-giris" type="button">Giriş</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#tab-cikis" type="button">Çıkış</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#tab-transfer" type="button">Transfer</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#tab-sayim" type="button">Sayım</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#tab-duzeltme" type="button">Düzeltme</button></li>
                    </ul>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="tab-content">
                        {{-- Giriş --}}
                        <div class="tab-pane fade show active" id="tab-giris">
                            <form method="POST" action="{{ route('stok.hareket.store', $item) }}" class="row g-3">
                                @csrf
                                <input type="hidden" name="type" value="giris">
                                <x-field name="warehouse_id" type="select" label="Depo" :options="$warehouses->pluck('name', 'id')" required col="col-md-6" />
                                <x-field name="quantity" type="number" step="0.01" min="0.01" label="Miktar" :suffix="$item->unit" required col="col-md-6" />
                                <x-field name="unit_price" type="number" step="0.01" min="0" label="Birim Fiyat (ops.)" :value="$item->unit_price" suffix="₺" col="col-md-6" />
                                <x-field name="reference" label="Referans / Belge No" placeholder="Fatura veya irsaliye no" col="col-md-6" />
                                <x-field name="note" label="Not" col="col-12" />
                                <div class="col-12"><button class="btn btn-success btn-sm" type="submit"><i class="bi bi-plus-circle me-1"></i>Stok Girişi Kaydet</button></div>
                            </form>
                        </div>

                        {{-- Çıkış --}}
                        <div class="tab-pane fade" id="tab-cikis">
                            <form method="POST" action="{{ route('stok.hareket.store', $item) }}" class="row g-3">
                                @csrf
                                <input type="hidden" name="type" value="cikis">
                                <x-field name="warehouse_id" type="select" label="Depo" :options="$warehouses->pluck('name', 'id')" required col="col-md-6" />
                                <x-field name="quantity" type="number" step="0.01" min="0.01" label="Miktar" :suffix="$item->unit" required col="col-md-6" />
                                <x-field name="reference" label="Referans / Talep No" col="col-md-6" />
                                <x-field name="note" label="Not" col="col-md-6" />
                                <div class="col-12"><button class="btn btn-danger btn-sm" type="submit"><i class="bi bi-dash-circle me-1"></i>Stok Çıkışı Kaydet</button></div>
                            </form>
                        </div>

                        {{-- Transfer --}}
                        <div class="tab-pane fade" id="tab-transfer">
                            <form method="POST" action="{{ route('stok.hareket.store', $item) }}" class="row g-3">
                                @csrf
                                <input type="hidden" name="type" value="transfer">
                                <x-field name="warehouse_id" type="select" label="Kaynak Depo" :options="$warehouses->pluck('name', 'id')" required col="col-md-6" />
                                <x-field name="to_warehouse_id" type="select" label="Hedef Depo" :options="$warehouses->pluck('name', 'id')" required col="col-md-6" />
                                <x-field name="quantity" type="number" step="0.01" min="0.01" label="Miktar" :suffix="$item->unit" required col="col-md-6" />
                                <x-field name="reference" label="Referans" col="col-md-6" />
                                <x-field name="note" label="Not" col="col-12" />
                                <div class="col-12"><button class="btn btn-info btn-sm text-white" type="submit"><i class="bi bi-arrow-left-right me-1"></i>Transfer Et</button></div>
                            </form>
                        </div>

                        {{-- Sayım --}}
                        <div class="tab-pane fade" id="tab-sayim">
                            <form method="POST" action="{{ route('stok.hareket.store', $item) }}" class="row g-3">
                                @csrf
                                <input type="hidden" name="type" value="sayim">
                                <x-field name="warehouse_id" type="select" label="Depo" :options="$warehouses->pluck('name', 'id')" required col="col-md-6" />
                                <x-field name="quantity" type="number" step="0.01" min="0" label="Sayılan Yeni Miktar" :suffix="$item->unit" help="Depo seviyesi bu değere güncellenir ve fark kaydedilir." required col="col-md-6" />
                                <x-field name="reference" label="Sayım Referansı" col="col-md-6" />
                                <x-field name="note" label="Not" col="col-md-6" />
                                <div class="col-12"><button class="btn btn-warning btn-sm" type="submit"><i class="bi bi-clipboard-check me-1"></i>Sayımı Uygula</button></div>
                            </form>
                        </div>

                        {{-- Düzeltme --}}
                        <div class="tab-pane fade" id="tab-duzeltme">
                            <form method="POST" action="{{ route('stok.hareket.store', $item) }}" class="row g-3">
                                @csrf
                                <input type="hidden" name="type" value="duzeltme">
                                <x-field name="warehouse_id" type="select" label="Depo" :options="$warehouses->pluck('name', 'id')" required col="col-md-6" />
                                <x-field name="quantity" type="number" step="0.01" label="Fark (+/-)" :suffix="$item->unit" help="Artırmak için pozitif, azaltmak için negatif değer girin." required col="col-md-6" />
                                <x-field name="reference" label="Referans" col="col-md-6" />
                                <x-field name="note" label="Gerekçe / Not" col="col-md-6" />
                                <div class="col-12"><button class="btn btn-secondary btn-sm" type="submit"><i class="bi bi-sliders me-1"></i>Düzeltmeyi Kaydet</button></div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @endcan

        {{-- Hareket Geçmişi --}}
        <div class="card">
            <div class="card-header fw-semibold">Hareket Geçmişi</div>
            <div class="table-responsive">
                <table class="table table-modern table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tarih</th>
                            <th>Tür</th>
                            <th>Depo</th>
                            <th class="text-end">Miktar</th>
                            <th class="text-end">Önce → Sonra</th>
                            <th>Kullanıcı</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td class="text-nowrap small text-muted">{{ $m->created_at?->format('d.m.Y H:i') }}</td>
                            <td><x-badge :tone="$m->type_tone">{{ $m->type_label }}</x-badge></td>
                            <td class="small">
                                {{ $m->warehouse?->name ?? '—' }}
                                @if ($m->toWarehouse)
                                    <i class="bi bi-arrow-right mx-1 text-muted"></i>{{ $m->toWarehouse->name }}
                                @endif
                                @if ($m->reference || $m->note)
                                    <div class="text-muted">{{ $m->reference }} {{ $m->note ? '· '.$m->note : '' }}</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap fw-semibold">{{ number_format((float) $m->quantity, 2, ',', '.') }}</td>
                            <td class="text-end text-nowrap small text-muted">{{ number_format((float) $m->quantity_before, 2, ',', '.') }} → {{ number_format((float) $m->quantity_after, 2, ',', '.') }}</td>
                            <td class="small">{{ $m->user?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="bi-arrow-left-right" title="Hareket kaydı yok" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($movements->hasPages())
                <div class="card-footer">{{ $movements->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
