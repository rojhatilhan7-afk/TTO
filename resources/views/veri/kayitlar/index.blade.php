@extends('layouts.app')
@section('title', $selectedCategory ? $selectedCategory->name.' · Veri Kayıtları' : 'Veri Kayıtları')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('veri.index') }}">Veri Yönetimi</a></li>
    <li class="breadcrumb-item active">{{ $selectedCategory ? $selectedCategory->name : 'Tüm Kayıtlar' }}</li>
@endsection
@section('content')
<x-page-header :title="$selectedCategory ? $selectedCategory->name : 'Tüm Veri Kayıtları'" :subtitle="$selectedCategory?->description ?? 'Tüm kategorilerdeki kurumsal veri kayıtları.'">
    <x-slot:actions>
        @if ($selectedCategory)
            @can('veri.export')
                <div class="btn-group">
                    <a href="{{ route('veri.disa-aktar', array_merge(request()->query(), ['kategori' => $selectedCategory->id, 'format' => 'xlsx'])) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-file-earmark-excel me-1"></i>Excel
                    </a>
                    <a href="{{ route('veri.disa-aktar', array_merge(request()->query(), ['kategori' => $selectedCategory->id, 'format' => 'csv'])) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-filetype-csv me-1"></i>CSV
                    </a>
                </div>
            @endcan
            @can('veri.import')
                <a href="{{ route('veri.ice-aktar.form', ['kategori' => $selectedCategory->id]) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-upload me-1"></i>İçe Aktar
                </a>
            @endcan
        @endif
        @can('veri.create')
            <a href="{{ route('veri.kayit.create', $selectedCategory ? ['kategori' => $selectedCategory->id] : []) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Yeni Kayıt
            </a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" action="{{ route('veri.kayit.index') }}" class="filter-bar">
        <input type="search" name="q" value="{{ $q }}" class="form-control search-input" placeholder="Başlık veya alan değerlerinde ara…">
        <select name="kategori" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm kategoriler</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected($selectedCategory?->id === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="durum" class="form-select" onchange="this.form.submit()">
            <option value="aktif" @selected($status === 'aktif')>Aktif</option>
            <option value="arsiv" @selected($status === 'arsiv')>Arşiv</option>
            <option value="tumu" @selected($status === 'tumu')>Tümü</option>
        </select>
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    </form>

    @php
        $listFields = $selectedCategory ? $selectedCategory->listFields : collect();
        $colCount = 4 + ($selectedCategory ? $listFields->count() : 1);
    @endphp

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Başlık</th>
                    @if (! $selectedCategory)
                        <th>Kategori</th>
                    @endif
                    @foreach ($listFields as $lf)
                        <th>{{ $lf->label }}</th>
                    @endforeach
                    <th>Durum</th>
                    <th>Güncellenme</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $rec)
                    <tr>
                        <td>
                            <a href="{{ route('veri.kayit.show', $rec) }}" class="fw-semibold text-decoration-none">{{ $rec->title }}</a>
                        </td>
                        @if (! $selectedCategory)
                            <td>
                                @if ($rec->category)
                                    <x-badge tone="primary">{{ $rec->category->name }}</x-badge>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        @foreach ($listFields as $lf)
                            <td>
                                @php($val = $rec->data[$lf->key] ?? null)
                                @if ($lf->type === 'url' && $val)
                                    <a href="{{ $val }}" target="_blank" rel="noopener" class="small">{{ \Illuminate\Support\Str::limit($val, 35) }}</a>
                                @elseif ($lf->type === 'boolean' && $val !== null)
                                    <x-badge :tone="$val ? 'success' : 'secondary'">{{ $val ? 'Evet' : 'Hayır' }}</x-badge>
                                @else
                                    {{ \Illuminate\Support\Str::limit($lf->formatValue($val), 45) }}
                                @endif
                            </td>
                        @endforeach
                        <td>
                            @if ($rec->status === 'arsiv')
                                <x-badge tone="secondary">Arşiv</x-badge>
                            @else
                                <x-badge tone="success">Aktif</x-badge>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $rec->updated_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('veri.kayit.show', $rec) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Görüntüle"><i class="bi bi-eye"></i></a>
                            @can('veri.update')
                                <a href="{{ route('veri.kayit.edit', $rec) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('veri.kayit.arsivle', $rec) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary btn-icon" title="{{ $rec->status === 'arsiv' ? 'Arşivden Geri Al' : 'Arşivle' }}">
                                        <i class="bi {{ $rec->status === 'arsiv' ? 'bi-arrow-counterclockwise' : 'bi-archive' }}"></i>
                                    </button>
                                </form>
                            @endcan
                            @can('veri.delete')
                                <x-delete-form :action="route('veri.kayit.destroy', $rec)" message="Veri kaydı kalıcı olarak silinecek: {{ $rec->title }}" />
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colCount }}">
                            <x-empty icon="bi-database" title="Kayıt bulunamadı" text="Filtreleri değiştirin veya yeni bir kayıt ekleyin." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($records->hasPages())
        <div class="card-footer">{{ $records->links() }}</div>
    @endif
</div>
@endsection
