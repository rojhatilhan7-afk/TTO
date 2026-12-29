@extends('layouts.app')
@section('title', 'Girişimler ve Projeler')
@section('content')
<x-page-header title="Girişimler ve Projeler" subtitle="Girişimci başvuruları, iş fikirleri, kuluçka ekipleri ve yatırım süreçleri.">
    <x-slot:actions>@can('girisimcilik.create')<a href="{{ route('girisimcilik.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Girişim</a>@endcan</x-slot:actions>
</x-page-header>
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Kod, girişim veya kurucu ara…">
        <select name="stage" class="form-select"><option value="">Tüm aşamalar</option>@foreach($stages as $k => $v)<option value="{{ $k }}" @selected(request('stage') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary">Filtrele</button>
    </form>
    <div class="table-responsive"><table class="table table-modern table-hover">
        <thead><tr><th>Kod / Girişim</th><th>Kurucu</th><th>Sektör</th><th>Aşama</th><th>Mentorluk / FSMH</th><th class="text-end">İşlem</th></tr></thead>
        <tbody>
        @forelse($items as $v)
            <tr>
                <td><a href="{{ route('girisimcilik.show', $v) }}" class="fw-semibold">{{ $v->code }} · {{ $v->name }}</a></td>
                <td class="small">{{ $v->founder_name }}</td>
                <td class="small">{{ $v->sector ?: '—' }}</td>
                <td><x-badge tone="secondary">{{ $stages[$v->stage] ?? $v->stage }}</x-badge></td>
                <td class="small"><x-badge tone="info">{{ $v->mentorings_count }} mentorluk</x-badge> <x-badge tone="secondary">{{ $v->ip_records_count }} FSMH</x-badge></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('girisimcilik.show', $v) }}" class="btn btn-sm btn-light">Detay</a>
                    @can('girisimcilik.update')<a href="{{ route('girisimcilik.edit', $v) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                    @can('girisimcilik.delete')<x-delete-form :action="route('girisimcilik.destroy', $v)" message="Girişim silinecek." />@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="bi-rocket-takeoff" title="Girişim kaydı yok" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
