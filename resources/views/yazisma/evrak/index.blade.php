@extends('layouts.app')
@section('title', $direction === 'incoming' ? 'Gelen Evrak Kayıtları' : 'Giden Evrak Kayıtları')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">{{ $direction === 'incoming' ? 'Gelen Evrak Kayıtları' : 'Giden Evrak Kayıtları' }}</li>
@endsection

@section('content')
<x-page-header :title="$direction === 'incoming' ? 'Gelen Evrak Kayıt Defteri' : 'Giden Evrak Kayıt Defteri'" :subtitle="$direction === 'incoming' ? 'Kuruma gelen resmî evrakların kayıt defteri.' : 'Kurumdan gönderilen resmî evrakların kayıt defteri.'">
    <x-slot:actions>
        @can('correspondence.create')
            <a href="{{ route('yazisma.evrak.create', ['yon' => $direction]) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Evrak Kaydı</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Evrak no, kurum, kişi veya konu ara…">
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="form-control" style="max-width:150px">
        <input type="date" name="to" value="{{ request('to') }}" class="form-control" style="max-width:150px">
        <button class="btn btn-primary"><i class="bi bi-funnel"></i>Filtrele</button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Evrak No</th><th>Evrak Tarihi</th><th>{{ $direction === 'incoming' ? 'Gönderen Kurum' : 'Alıcı Kurum' }}</th><th>Konu</th><th>İlgili / Birim</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td><a href="{{ route('yazisma.evrak.show', $item) }}" class="fw-semibold">{{ $item->register_no }}</a></td>
                    <td class="text-nowrap">{{ $item->document_date->format('d.m.Y') }}</td>
                    <td><div>{{ $item->institution }}</div><small class="text-muted">{{ $item->sender_or_recipient }}</small></td>
                    <td>{{ $item->subject }}</td>
                    <td class="small">{{ $item->relatedPersonnel?->full_name ?? $item->preparedBy?->full_name ?? '—' }} @if($item->unit)<div class="text-muted">{{ $item->unit }}</div>@endif</td>
                    <td><x-badge :tone="$item->status === 'tamamlandi' ? 'success' : 'secondary'">{{ $statuses[$item->status] ?? $item->status }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('yazisma.evrak.show', $item) }}" class="btn btn-sm btn-light">Detay</a>
                        @can('correspondence.delete')<x-delete-form :action="route('yazisma.evrak.destroy', $item)" message="Evrak kaydı silinecek: {{ $item->register_no }}" />@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-journal-text" title="Evrak kaydı bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
