@extends('layouts.app')
@section('title', $direction === 'incoming' ? 'Gelen E-Postalar' : 'Gönderilen E-Postalar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">{{ $direction === 'incoming' ? 'Gelen E-Postalar' : 'Gönderilen E-Postalar' }}</li>
@endsection

@section('content')
<x-page-header :title="$direction === 'incoming' ? 'Gelen E-Postalar' : 'Gönderilen E-Postalar'" :subtitle="$direction === 'incoming' ? 'Kurumsal posta kutularına ulaşan ve takip edilen e-postalar.' : 'Sistem üzerinden taslak olarak hazırlanan veya gönderilen e-postalar.'">
    <x-slot:actions>
        @can('correspondence.create')
            @if ($direction === 'incoming')
                <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#incomingModal"><i class="bi bi-plus-lg"></i>Gelen E-Posta Kaydet</button>
            @endif
            <a href="{{ route('yazisma.eposta.create') }}" class="btn btn-primary"><i class="bi bi-send"></i>Yeni E-Posta</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Konu, adres, proje veya etkinlik ara…">
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="personnel_id" class="form-select"><option value="">Tüm personel</option>@foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id') == $p->id)>{{ $p->full_name }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="form-control" style="max-width:150px">
        <input type="date" name="to" value="{{ request('to') }}" class="form-control" style="max-width:150px">
        <button class="btn btn-primary"><i class="bi bi-funnel"></i>Filtrele</button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Konu</th><th>{{ $direction === 'incoming' ? 'Gönderen' : 'Alıcılar' }}</th><th>Durum</th><th>Teslim Durumu</th><th>İlgili Personel</th><th>Tarih</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($emails as $e)
                <tr>
                    <td>
                        <a href="{{ route('yazisma.eposta.show', $e) }}" class="{{ $e->is_read ? 'fw-medium' : 'fw-bold' }}">
                            @if($e->is_private)<i class="bi bi-lock-fill text-warning me-1" title="Özel yazışma"></i>@endif
                            {{ $e->subject }}
                        </a>
                        @if($e->attachments_count)<small class="text-muted ms-1"><i class="bi bi-paperclip"></i>{{ $e->attachments_count }}</small>@endif
                    </td>
                    <td class="small">{{ $direction === 'incoming' ? ($e->from_name ? "{$e->from_name} ({$e->from_address})" : $e->from_address) : implode(', ', $e->to_addresses ?? []) }}</td>
                    <td><x-badge :tone="in_array($e->status, ['basarisiz']) ? 'danger' : (in_array($e->status, ['gonderildi','tamamlandi','cevaplandi']) ? 'success' : 'secondary')">{{ $statuses[$e->status] ?? $e->status }}</x-badge></td>
                    <td class="small text-muted">{{ \App\Models\Email::deliveryStatuses()[$e->delivery_status] ?? $e->delivery_status }}</td>
                    <td class="small">{{ $e->assignedPersonnel?->full_name ?? '—' }}</td>
                    <td class="text-muted text-nowrap small">{{ ($e->received_at ?? $e->sent_at ?? $e->created_at)->format('d.m.Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('yazisma.eposta.show', $e) }}" class="btn btn-sm btn-light">Detay</a>
                        @can('correspondence.delete')<x-delete-form :action="route('yazisma.eposta.destroy', $e)" message="E-posta kaydı silinecek." />@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-envelope" title="E-posta kaydı bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($emails->hasPages())<div class="card-footer">{{ $emails->links() }}</div>@endif
</div>

@if ($direction === 'incoming')
@can('correspondence.create')
<div class="modal fade" id="incomingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('yazisma.eposta.gelen-kaydet') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-semibold">Gelen E-Posta Kaydet</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <x-field name="email_account_id" type="select" label="Posta Hesabı" :options="$accounts->pluck('name', 'id')" />
                <x-field name="message_id" label="Message-ID (isteğe bağlı)" placeholder="Mükerrer kontrolü için" />
                <x-field name="from_address" type="email" label="Gönderen E-Posta" required />
                <x-field name="from_name" label="Gönderen Adı" />
                <x-field name="to" label="Alıcı E-Posta(lar)" placeholder="tto@kurum.edu.tr" required />
                <x-field name="subject" label="Konu" required />
                <x-field name="body_text" type="textarea" label="İçerik" col="col-12" rows="4" />
                <x-field name="project_ref" label="İlgili Proje" />
                <x-field name="event_ref" label="İlgili Etkinlik" />
                <div class="col-md-6"><label class="form-label">Ek Dosyalar</label><input type="file" name="attachments[]" multiple class="form-control"></div>
                <x-field name="is_private" type="checkbox" label="Özel / Gizli yazışma" />
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button><button type="submit" class="btn btn-primary">Kaydet</button></div>
        </form>
    </div>
</div>
@endcan
@endif
@endsection
