@extends('layouts.app')
@section('title', 'Üniversite-Sanayi İş Birlikleri')
@section('content')
<x-page-header title="İş Birlikleri ve Ortak Projeler" subtitle="Talepler, eşleştirmeler, sanayi problemleri, Ar-Ge projeleri ve protokoller.">
    <x-slot:actions>@can('usi.create')<a href="{{ route('usi.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni İş Birliği</a>@endcan</x-slot:actions>
</x-page-header>
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Kod, başlık veya akademisyen ara…">
        <select name="type" class="form-select"><option value="">Tüm türler</option>@foreach($types as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary">Filtrele</button>
    </form>
    <div class="table-responsive"><table class="table table-modern table-hover">
        <thead><tr><th>Kod / Başlık</th><th>Firma</th><th>Akademisyen</th><th>Tür</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
        <tbody>
        @forelse($items as $c)
            <tr>
                <td><a href="{{ route('usi.show', $c) }}" class="fw-semibold">{{ $c->code }} · {{ $c->title }}</a></td>
                <td class="small">{{ $c->organization?->name }}</td>
                <td class="small">{{ $c->academic_name ?: '—' }}</td>
                <td><x-badge tone="secondary">{{ $types[$c->type] ?? $c->type }}</x-badge></td>
                <td><x-badge :tone="$c->status === 'tamamlandi' ? 'success' : 'secondary'">{{ $statuses[$c->status] ?? $c->status }}</x-badge></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('usi.show', $c) }}" class="btn btn-sm btn-light">Detay</a>
                    @can('usi.update')<a href="{{ route('usi.edit', $c) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                    @can('usi.delete')<x-delete-form :action="route('usi.destroy', $c)" message="İş birliği silinecek." />@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="bi-buildings" title="İş birliği kaydı yok" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
