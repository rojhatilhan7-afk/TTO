@extends('layouts.app')
@section('title', 'Fikrî ve Sınai Mülkiyet Kayıtları')
@section('content')
<x-page-header title="Buluş Bildirimleri ve FSMH Başvuruları" subtitle="Patent, faydalı model, marka, tasarım, lisanslama ve ticarileştirme kayıtları.">
    <x-slot:actions>@can('fsmh.create')<a href="{{ route('fsmh.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Kayıt</a>@endcan</x-slot:actions>
</x-page-header>
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Kayıt no, başvuru no, başlık veya buluşçu ara…">
        <select name="ip_type" class="form-select"><option value="">Tüm türler</option>@foreach($ipTypes as $k => $v)<option value="{{ $k }}" @selected(request('ip_type') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary">Filtrele</button>
    </form>
    <div class="table-responsive"><table class="table table-modern table-hover">
        <thead><tr><th>Kayıt No / Başlık</th><th>Tür</th><th>Buluşçular</th><th>Başvuru No / Son Tarih</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
        <tbody>
        @forelse($items as $ip)
            <tr>
                <td><a href="{{ route('fsmh.show', $ip) }}" class="fw-semibold">{{ $ip->record_no }} · {{ $ip->title }}</a></td>
                <td><x-badge tone="secondary">{{ $ipTypes[$ip->ip_type] ?? $ip->ip_type }}</x-badge></td>
                <td class="small">{{ \Illuminate\Support\Str::limit($ip->inventors, 45) }}</td>
                <td class="small">{{ $ip->application_no ?: '—' }} @if($ip->deadline_date)<div class="text-muted">Son: {{ $ip->deadline_date->format('d.m.Y') }}</div>@endif</td>
                <td><x-badge :tone="in_array($ip->status, ['tescil_edildi','lisanslandi','ticarilestirildi']) ? 'success' : 'secondary'">{{ $statuses[$ip->status] ?? $ip->status }}</x-badge></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('fsmh.show', $ip) }}" class="btn btn-sm btn-light">Detay</a>
                    @can('fsmh.update')<a href="{{ route('fsmh.edit', $ip) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                    @can('fsmh.delete')<x-delete-form :action="route('fsmh.destroy', $ip)" message="FSMH kaydı silinecek." />@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="bi-lightbulb" title="FSMH kaydı yok" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
