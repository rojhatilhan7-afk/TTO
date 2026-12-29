@extends('layouts.app')
@section('title', 'Veri Kategorileri')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('veri.index') }}">Veri Yönetimi</a></li>
    <li class="breadcrumb-item active">Kategoriler</li>
@endsection
@section('content')
<x-page-header title="Veri Kategorileri ve Dinamik Alanlar" subtitle="Yeni kategori oluşturun veya mevcut kategorilerin alanlarını düzenleyin.">
    <x-slot:actions>
        <a href="{{ route('veri.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Veri Yönetimi</a>
        <a href="{{ route('veri.kategoriler.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Kategori</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Kısa Ad (Slug)</th>
                    <th>Alan Sayısı</th>
                    <th>Kayıt Sayısı</th>
                    <th>Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $cat)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="stat-icon tone-primary" style="width:34px;height:34px;font-size:1rem;"><i class="bi {{ $cat->icon ?: 'bi-database' }}"></i></span>
                                <div>
                                    <div class="fw-semibold">{{ $cat->name }}</div>
                                    @if ($cat->description)
                                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($cat->description, 70) }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><code>{{ $cat->slug }}</code></td>
                        <td><x-badge tone="info">{{ $cat->fields_count }} alan</x-badge></td>
                        <td>
                            <a href="{{ route('veri.kayit.index', ['kategori' => $cat->id]) }}" class="text-decoration-none">
                                {{ $cat->records_count }} kayıt
                            </a>
                        </td>
                        <td>
                            @if ($cat->is_active)
                                <x-badge tone="success">Aktif</x-badge>
                            @else
                                <x-badge tone="secondary">Pasif</x-badge>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('veri.kategoriler.edit', $cat) }}" class="btn btn-sm btn-outline-secondary" title="Düzenle &amp; Alanlar">
                                <i class="bi bi-sliders me-1"></i>Düzenle
                            </a>
                            <x-delete-form :action="route('veri.kategoriler.destroy', $cat)" message="Kategori ve alan tanımları silinecek: {{ $cat->name }}" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6"><x-empty icon="bi-collection" title="Henüz kategori tanımlanmamış" /></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
