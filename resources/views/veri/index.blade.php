@extends('layouts.app')
@section('title', 'Veri Yönetimi')
@section('content')
<x-page-header title="Veri Yönetimi" subtitle="Dinamik alanlı kurumsal veri kategorileri ve kayıtları.">
    <x-slot:actions>
        @can('veri.manage')
            <a href="{{ route('veri.kategoriler.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-sliders me-1"></i>Kategoriler &amp; Alanlar
            </a>
        @endcan
        @can('veri.import')
            <a href="{{ route('veri.ice-aktar.form') }}" class="btn btn-outline-secondary">
                <i class="bi bi-upload me-1"></i>İçe Aktar
            </a>
        @endcan
        @can('veri.create')
            <a href="{{ route('veri.kayit.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Yeni Kayıt
            </a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-collection" label="Aktif Kategori" :value="$categories->count()" tone="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-database-check" label="Aktif Kayıt" :value="$activeRecords" tone="success" :href="route('veri.kayit.index', ['durum' => 'aktif'])" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-archive" label="Arşiv Kayıt" :value="$archivedRecords" tone="secondary" :href="route('veri.kayit.index', ['durum' => 'arsiv'])" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-layers" label="Toplam Kayıt" :value="$totalRecords" tone="info" :href="route('veri.kayit.index', ['durum' => 'tumu'])" />
    </div>
</div>

{{-- Kategori Kartları --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="section-title mb-0">Veri Kategorileri</h6>
    <a href="{{ route('veri.kayit.index') }}" class="small text-decoration-none">Tüm kayıtları görüntüle <i class="bi bi-arrow-right"></i></a>
</div>

@if ($categories->isEmpty())
    <div class="card mb-4">
        <div class="card-body">
            <x-empty icon="bi-database" title="Henüz veri kategorisi yok" text="Yeni kategori oluşturarak dinamik veri kayıtları tutmaya başlayabilirsiniz." />
        </div>
    </div>
@else
    <div class="row g-3 mb-4">
        @foreach ($categories as $cat)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start gap-3 mb-2">
                            <span class="stat-icon tone-primary flex-shrink-0">
                                <i class="bi {{ $cat->icon ?: 'bi-database' }}"></i>
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <h6 class="mb-1 text-truncate">
                                    <a href="{{ route('veri.kayit.index', ['kategori' => $cat->id]) }}" class="text-decoration-none stretched-link">
                                        {{ $cat->name }}
                                    </a>
                                </h6>
                                <p class="text-muted small mb-0" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    {{ $cat->description ?: 'Açıklama belirtilmedi.' }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-auto pt-3 d-flex justify-content-between align-items-center border-top small text-muted">
                            <span><i class="bi bi-list-ul me-1"></i>{{ $cat->fields_count }} alan</span>
                            <span><strong class="text-body">{{ $cat->active_records_count }}</strong> aktif kayıt</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- Genel Arama + Son Kayıtlar --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-semibold">{{ $q !== '' ? 'Arama Sonuçları' : 'Son Güncellenen Kayıtlar' }}</span>
        <form method="GET" action="{{ route('veri.index') }}" class="d-flex gap-2" style="max-width: 360px; width: 100%;">
            <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Başlık veya alan değerlerinde ara…">
            <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            @if ($q !== '')
                <a href="{{ route('veri.index') }}" class="btn btn-sm btn-outline-secondary" title="Temizle"><i class="bi bi-x-lg"></i></a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Başlık</th>
                    <th>Kategori</th>
                    <th>Durum</th>
                    <th>Oluşturan</th>
                    <th>Güncellenme</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentRecords as $rec)
                    <tr>
                        <td>
                            <a href="{{ route('veri.kayit.show', $rec) }}" class="fw-semibold text-decoration-none">{{ $rec->title }}</a>
                        </td>
                        <td>
                            @if ($rec->category)
                                <a href="{{ route('veri.kayit.index', ['kategori' => $rec->category->id]) }}" class="text-decoration-none">
                                    <x-badge tone="primary">{{ $rec->category->name }}</x-badge>
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if ($rec->status === 'arsiv')
                                <x-badge tone="secondary">Arşiv</x-badge>
                            @else
                                <x-badge tone="success">Aktif</x-badge>
                            @endif
                        </td>
                        <td class="text-muted">{{ $rec->creator?->name ?? '—' }}</td>
                        <td class="text-muted">{{ $rec->updated_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('veri.kayit.show', $rec) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Görüntüle"><i class="bi bi-eye"></i></a>
                            @can('veri.update')
                                <a href="{{ route('veri.kayit.edit', $rec) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty icon="bi-database" title="{{ $q !== '' ? 'Aramanızla eşleşen kayıt bulunamadı' : 'Henüz veri kaydı yok' }}" text="{{ $q !== '' ? 'Farklı anahtar kelimelerle tekrar deneyin.' : 'Kategorilerden birini seçerek ilk kaydı oluşturabilirsiniz.' }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
