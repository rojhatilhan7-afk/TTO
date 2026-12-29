@extends('layouts.app')
@section('title', 'Demirbaş Yönetimi')
@section('content')
<x-page-header title="Demirbaş Yönetimi" subtitle="Kurumsal demirbaşları, zimmet kayıtlarını, QR etiketlerini ve bakım süreçlerini yönetin.">
    <x-slot:actions>
        <a href="{{ route('demirbas.zimmetler') }}" class="btn btn-light"><i class="bi bi-person-badge me-1"></i>Zimmetler</a>
        <a href="{{ route('demirbas.bakimlar') }}" class="btn btn-light"><i class="bi bi-wrench me-1"></i>Bakım / Onarım</a>
        @can('aktarim.upload')
            <a href="{{ route('aktarim.index', ['modul' => 'demirbas']) }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel İçe Aktar</a>
        @endcan
        @can('demirbas.create')
            <a href="{{ route('demirbas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Demirbaş</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-laptop" label="Toplam Demirbaş" :value="$stats['total']" tone="primary" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-person-check" label="Zimmetli" :value="$stats['assigned']" tone="info" :href="route('demirbas.index', ['status' => 'zimmetli'])" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-check-circle" label="Aktif (Boşta)" :value="$stats['available']" tone="success" :href="route('demirbas.index', ['status' => 'aktif'])" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="bi-tools" label="Bakım / Arıza" :value="$stats['maintenance']" :tone="$stats['maintenance'] > 0 ? 'warning' : 'secondary'" :href="route('demirbas.bakimlar')" />
    </div>
</div>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Demirbaş no, ad, seri no, marka, konum ara…">
        <select name="category" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm kategoriler</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm durumlar</option>
            @foreach ($statuses as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="personnel_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm personeller</option>
            @foreach ($personnel as $p)
                <option value="{{ $p->id }}" @selected((string) request('personnel_id') === (string) $p->id)>{{ $p->full_name }}</option>
            @endforeach
        </select>
        <div class="form-check d-flex align-items-center gap-1 ms-1 mb-0">
            <input class="form-check-input" type="checkbox" name="warranty_expiring" value="1" id="f_warr" @checked(request()->boolean('warranty_expiring')) onchange="this.form.submit()">
            <label class="form-check-label small text-nowrap" for="f_warr">Garantisi yaklaşan</label>
        </div>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'category', 'status', 'personnel_id', 'warranty_expiring']))
            <a href="{{ route('demirbas.index') }}" class="btn btn-light" title="Filtreleri temizle"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Demirbaş</th>
                    <th>Kategori</th>
                    <th>Konum / Birim</th>
                    <th>Zimmetli Personel</th>
                    <th>Garanti</th>
                    <th>Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($assets as $asset)
                <tr>
                    <td>
                        <a href="{{ route('demirbas.show', $asset) }}" class="fw-semibold text-decoration-none">{{ $asset->name }}</a>
                        <div class="small text-muted">
                            <code>{{ $asset->asset_no }}</code>
                            @if ($asset->brand) · {{ $asset->brand }} {{ $asset->model }} @endif
                            @if ($asset->serial_number) · SN: {{ $asset->serial_number }} @endif
                        </div>
                    </td>
                    <td class="small">{{ $asset->category ?: '—' }}</td>
                    <td class="small">
                        <div>{{ $asset->location ?: '—' }}</div>
                        @if ($asset->unit)<div class="text-muted">{{ $asset->unit }}</div>@endif
                    </td>
                    <td class="small">{{ $asset->personnel?->full_name ?? '—' }}</td>
                    <td class="small text-nowrap">
                        @if ($asset->warranty_end_date)
                            @php($daysLeft = (int) now()->startOfDay()->diffInDays($asset->warranty_end_date->startOfDay(), false))
                            <div>{{ $asset->warranty_end_date->format('d.m.Y') }}</div>
                            @if ($daysLeft < 0)
                                <span class="text-muted">Süresi doldu</span>
                            @elseif ($daysLeft <= 30)
                                <x-badge tone="warning">{{ $daysLeft }} gün kaldı</x-badge>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td><x-badge :tone="$asset->status_tone">{{ $asset->status_label }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('demirbas.show', $asset) }}" class="btn btn-sm btn-outline-primary btn-icon" title="Detay"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('demirbas.etiket', $asset) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="QR Etiket" target="_blank"><i class="bi bi-qr-code"></i></a>
                        @can('demirbas.update')
                            <a href="{{ route('demirbas.edit', $asset) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                        @endcan
                        @can('demirbas.delete')
                            <x-delete-form :action="route('demirbas.destroy', $asset)" message="Demirbaş silinecek: {{ $asset->name }}" />
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-laptop" title="Demirbaş bulunamadı" text="Filtreleri değiştirin veya yeni bir demirbaş ekleyin." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($assets->hasPages())
        <div class="card-footer">{{ $assets->links() }}</div>
    @endif
</div>
@endsection
