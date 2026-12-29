@extends('layouts.app')
@section('title', $record->title)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('veri.index') }}">Veri Yönetimi</a></li>
    @if ($record->category)
        <li class="breadcrumb-item"><a href="{{ route('veri.kayit.index', ['kategori' => $record->category->id]) }}">{{ $record->category->name }}</a></li>
    @endif
    <li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($record->title, 40) }}</li>
@endsection
@section('content')
<x-page-header :title="$record->title" :subtitle="$record->category?->name">
    <x-slot:actions>
        @can('veri.update')
            <a href="{{ route('veri.kayit.edit', $record) }}" class="btn btn-primary">
                <i class="bi bi-pencil me-1"></i>Düzenle
            </a>
            <form method="POST" action="{{ route('veri.kayit.arsivle', $record) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi {{ $record->status === 'arsiv' ? 'bi-arrow-counterclockwise' : 'bi-archive' }} me-1"></i>
                    {{ $record->status === 'arsiv' ? 'Arşivden Geri Al' : 'Arşivle' }}
                </button>
            </form>
        @endcan
        @can('veri.delete')
            <x-delete-form :action="route('veri.kayit.destroy', $record)" class="btn btn-outline-danger" label="Sil" message="Bu veri kaydı kalıcı olarak silinecek: {{ $record->title }}" />
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header fw-semibold">Kayıt Alanları</div>
            <div class="card-body">
                @if (! $record->category || $record->category->fields->isEmpty())
                    <x-empty icon="bi-input-cursor-text" title="Bu kategori için alan tanımlanmamış" />
                @else
                    <dl class="meta-list mb-0">
                        @foreach ($record->category->fields as $field)
                            @php($val = $record->data[$field->key] ?? null)
                            <div class="row py-2 border-bottom">
                                <dt class="col-sm-4 text-muted">{{ $field->label }}</dt>
                                <dd class="col-sm-8 mb-0">
                                    @if ($field->type === 'url' && $val)
                                        <a href="{{ $val }}" target="_blank" rel="noopener">{{ $val }} <i class="bi bi-box-arrow-up-right small"></i></a>
                                    @elseif ($field->type === 'email' && $val)
                                        <a href="mailto:{{ $val }}">{{ $val }}</a>
                                    @elseif ($field->type === 'boolean' && $val !== null)
                                        <x-badge :tone="$val ? 'success' : 'secondary'">{{ $val ? 'Evet' : 'Hayır' }}</x-badge>
                                    @elseif ($field->type === 'textarea' && $val)
                                        <div style="white-space: pre-line;">{{ $val }}</div>
                                    @else
                                        {{ $field->formatValue($val) }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold">Kayıt Bilgileri</div>
            <div class="card-body">
                <dl class="meta-list mb-0">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Durum</dt>
                        <dd class="mb-0">
                            @if ($record->status === 'arsiv')
                                <x-badge tone="secondary">Arşiv</x-badge>
                            @else
                                <x-badge tone="success">Aktif</x-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Kategori</dt>
                        <dd class="mb-0">{{ $record->category?->name ?? '—' }}</dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Oluşturan</dt>
                        <dd class="mb-0">{{ $record->creator?->name ?? '—' }}</dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Oluşturulma</dt>
                        <dd class="mb-0">{{ $record->created_at?->format('d.m.Y H:i') }}</dd>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <dt class="text-muted">Son Güncelleme</dt>
                        <dd class="mb-0">{{ $record->updated_at?->format('d.m.Y H:i') }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
