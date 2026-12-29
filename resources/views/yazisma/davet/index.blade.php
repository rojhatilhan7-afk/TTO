@extends('layouts.app')
@section('title', 'Davet Mektupları')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">Davet Mektupları</li>
@endsection

@section('content')
<x-page-header title="Davet Mektupları ve Katılım Takibi" subtitle="Etkinlik davet mektuplarını oluşturun, PDF üretin ve güvenli RSVP bağlantılarıyla katılımı takip edin.">
    <x-slot:actions>
        @can('correspondence.create')<a href="{{ route('yazisma.davet.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Davet Mektubu</a>@endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Başlık, etkinlik veya konu ara…">
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary"><i class="bi bi-funnel"></i>Filtrele</button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Davet Başlığı</th><th>Etkinlik</th><th>Etkinlik Tarihi</th><th>Davetli / Katılım</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($letters as $l)
                <tr>
                    <td><a href="{{ route('yazisma.davet.show', $l) }}" class="fw-semibold">{{ $l->title }}</a></td>
                    <td>{{ $l->event_name }}</td>
                    <td class="text-nowrap">{{ $l->event_date?->format('d.m.Y') ?? '—' }}</td>
                    <td class="small">
                        <x-badge tone="secondary">{{ $l->recipients_count }} kişi</x-badge>
                        <x-badge tone="success">{{ $l->accepted_count }} onay</x-badge>
                        <x-badge tone="danger">{{ $l->declined_count }} ret</x-badge>
                        <x-badge tone="warning">{{ $l->pending_count }} bekliyor</x-badge>
                    </td>
                    <td><x-badge tone="secondary">{{ $statuses[$l->status] ?? $l->status }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('yazisma.davet.show', $l) }}" class="btn btn-sm btn-light">Detay</a>
                        @can('correspondence.delete')<x-delete-form :action="route('yazisma.davet.destroy', $l)" message="Davet mektubu silinecek." />@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-envelope-paper" title="Davet mektubu bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($letters->hasPages())<div class="card-footer">{{ $letters->links() }}</div>@endif
</div>
@endsection
