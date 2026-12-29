@extends('layouts.app')
@section('title', 'Eğitim Listesi')
@section('content')
<x-page-header title="Eğitim ve Farkındalık Listesi" subtitle="Programlar, seminerler, konferanslar ve atölyeler.">
    <x-slot:actions>
        @can('aktarim.upload')<a href="{{ route('aktarim.index', ['modul' => 'egitim']) }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet"></i>Excel / Dosyadan Eğitim Aktar</a>@endcan
        @can('egitim.create')<a href="{{ route('egitim.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Eğitim</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Kod, başlık veya eğitmen ara…">
        <select name="type" class="form-select"><option value="">Tüm türler</option>@foreach($types as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary"><i class="bi bi-funnel"></i>Filtrele</button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Kod / Başlık</th><th>Tür</th><th>Tarih</th><th>Eğitmen</th><th>Katılımcı</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse($items as $t)
                <tr>
                    <td><a href="{{ route('egitim.show', $t) }}" class="fw-semibold">{{ $t->code }} · {{ $t->title }}</a></td>
                    <td><x-badge tone="secondary">{{ $types[$t->type] ?? $t->type }}</x-badge></td>
                    <td class="text-nowrap">{{ $t->start_date->format('d.m.Y') }}</td>
                    <td class="small">{{ $t->trainer_name ?: '—' }}</td>
                    <td><x-badge tone="info">{{ $t->participants_count }}</x-badge></td>
                    <td><x-badge :tone="$t->status === 'tamamlandi' ? 'success' : 'secondary'">{{ $statuses[$t->status] ?? $t->status }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('egitim.show', $t) }}" class="btn btn-sm btn-light">Detay</a>
                        @can('egitim.update')<a href="{{ route('egitim.edit', $t) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                        @can('egitim.delete')<x-delete-form :action="route('egitim.destroy', $t)" message="Eğitim silinecek." />@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-mortarboard" title="Eğitim kaydı yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
