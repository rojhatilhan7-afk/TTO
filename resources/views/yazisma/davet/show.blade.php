@extends('layouts.app')
@section('title', $letter->title)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('yazisma.davet.index') }}">Davet Mektupları</a></li>
    <li class="breadcrumb-item active">{{ $letter->title }}</li>
@endsection

@section('content')
<x-page-header :title="$letter->title" :subtitle="$letter->event_name.($letter->event_date ? ' · '.$letter->event_date->format('d.m.Y') : '')">
    <x-slot:actions>
        @can('correspondence.send')
            <a href="{{ route('yazisma.davet.onay', $letter) }}" class="btn btn-primary"><i class="bi bi-send"></i>Toplu Gönderim Onayı</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Davetli Listesi ({{ $letter->recipients->count() }})</div>
            <div class="table-responsive">
                <table class="table table-modern table-hover">
                    <thead><tr><th>Ad Soyad / Kurum</th><th>E-Posta</th><th>Durum</th><th>Yanıt</th><th class="text-end">İşlem</th></tr></thead>
                    <tbody>
                    @forelse ($letter->recipients as $r)
                        <tr>
                            <td><div class="fw-medium">{{ $r->full_name }}</div><small class="text-muted">{{ $r->institution ?? '—' }}</small></td>
                            <td class="small">{{ $r->email }}</td>
                            <td>
                                @php($tone = match($r->status){ 'katilim_onaylandi'=>'success', 'katilim_reddedildi'=>'danger', 'katilim_bekleniyor','gonderildi'=>'warning', default=>'secondary' })
                                <x-badge :tone="$tone">{{ $r->status_label }}</x-badge>
                            </td>
                            <td class="small text-muted">
                                @if($r->rsvp_responded_at){{ $r->rsvp_responded_at->format('d.m.Y H:i') }}@if($r->rsvp_note)<div>{{ $r->rsvp_note }}</div>@endif
                                @else — @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('yazisma.davet.pdf', [$letter, $r]) }}" class="btn btn-sm btn-light" title="PDF İndir"><i class="bi bi-filetype-pdf"></i></a>
                                <a href="{{ route('davet.rsvp.show', $r->rsvp_token) }}" target="_blank" class="btn btn-sm btn-light" title="RSVP Bağlantısı"><i class="bi bi-link-45deg"></i></a>
                                @can('correspondence.update')<x-delete-form :action="route('yazisma.davet.davetli.sil', [$letter, $r])" message="Davetli kaldırılacak." />@endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="bi-people" title="Henüz davetli eklenmedi" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Davet Metni</div>
            <div class="card-body">
                <div class="fw-semibold mb-2">Konu: {{ $letter->subject }}</div>
                <div style="white-space:pre-wrap">{{ $letter->body }}</div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('correspondence.update')
        <div class="card">
            <div class="card-header">Davetli Ekle</div>
            <form method="POST" action="{{ route('yazisma.davet.davetli.ekle', $letter) }}" class="card-body vstack gap-2">
                @csrf
                <label class="form-label mb-0">Ad Soyad *</label>
                <input type="text" name="full_name" class="form-control" required>
                <label class="form-label mb-0">Kurum</label>
                <input type="text" name="institution" class="form-control">
                <label class="form-label mb-0">E-Posta *</label>
                <input type="email" name="email" class="form-control" required>
                <button class="btn btn-primary mt-2" type="submit">Listeye Ekle</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
