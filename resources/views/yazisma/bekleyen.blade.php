@extends('layouts.app')
@section('title', 'Cevap Bekleyen İşlemler')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">Cevap Bekleyen İşlemler</li>
@endsection

@section('content')
<x-page-header title="Cevap Bekleyen İşlemler" subtitle="Cevap bekleyen resmî yazılar, cevapsız davetler, başarısız gönderimler ve atanmamış e-postalar." />

<div class="vstack gap-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Cevap Bekleyen Resmî Yazılar</span>
            <x-badge tone="warning">{{ $awaitingOfficial->count() }}</x-badge>
        </div>
        <div class="table-responsive">
            <table class="table table-modern table-hover">
                <thead><tr><th>Takip No</th><th>Kurum</th><th>Konu</th><th>Sorumlu</th><th>Son Tarih</th><th>Öncelik</th><th>Durum</th></tr></thead>
                <tbody>
                @forelse ($awaitingOfficial as $item)
                    <tr>
                        <td><a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="fw-semibold">{{ $item->tracking_no }}</a></td>
                        <td>{{ $item->institution }}</td>
                        <td>{{ $item->subject }}</td>
                        <td>{{ $item->responsible?->full_name ?? '—' }}</td>
                        <td class="text-nowrap">
                            @if ($item->due_date)
                                {{ $item->due_date->format('d.m.Y') }}
                                @if ($item->is_overdue)<x-badge tone="danger" class="ms-1">+{{ $item->overdue_days }}g</x-badge>@endif
                            @else — @endif
                        </td>
                        <td><x-badge tone="secondary">{{ \App\Models\OfficialCorrespondence::priorities()[$item->priority] ?? $item->priority }}</x-badge></td>
                        <td><x-badge tone="warning">{{ $item->status_label }}</x-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="bi-check2-circle" title="Cevap bekleyen resmî yazı yok" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Gönderim Hatası Yaşayan E-Postalar</span><x-badge tone="danger">{{ $failedEmails->count() }}</x-badge></div>
                <div class="list-group list-group-flush">
                    @forelse ($failedEmails as $e)
                        <a href="{{ route('yazisma.eposta.show', $e) }}" class="list-group-item list-group-item-action">
                            <div class="fw-medium">{{ $e->subject }}</div>
                            <small class="text-danger">{{ \Illuminate\Support\Str::limit($e->last_error, 120) }}</small>
                        </a>
                    @empty
                        <x-empty icon="bi-check-circle" title="Hatalı gönderim yok" />
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Atanmamış Gelen E-Postalar</span><x-badge tone="info">{{ $unassignedEmails->count() }}</x-badge></div>
                <div class="list-group list-group-flush">
                    @forelse ($unassignedEmails as $e)
                        <a href="{{ route('yazisma.eposta.show', $e) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <div><div class="fw-medium">{{ $e->subject }}</div><small class="text-muted">{{ $e->from_address }}</small></div>
                            <small class="text-muted">{{ ($e->received_at ?? $e->created_at)->format('d.m.Y') }}</small>
                        </a>
                    @empty
                        <x-empty icon="bi-inbox" title="Atanmamış e-posta yok" />
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Cevap Alınmamış Davetler</span><x-badge tone="secondary">{{ $unansweredInvites->count() }}</x-badge></div>
                <div class="list-group list-group-flush">
                    @forelse ($unansweredInvites as $r)
                        <a href="{{ route('yazisma.davet.show', $r->invitation_letter_id) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <div><div class="fw-medium">{{ $r->full_name }}</div><small class="text-muted">{{ $r->letter?->event_name }} · {{ $r->email }}</small></div>
                            <small class="text-muted">{{ $r->sent_at?->format('d.m.Y') }}</small>
                        </a>
                    @empty
                        <x-empty icon="bi-envelope-check" title="Cevap bekleyen davet yok" />
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Uzun Süredir İşlem Görmeyenler ({{ $settings->stale_days }}+ gün)</span><x-badge tone="warning">{{ $staleItems->count() }}</x-badge></div>
                <div class="list-group list-group-flush">
                    @forelse ($staleItems as $s)
                        <a href="{{ route($s->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $s) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <div><div class="fw-medium">{{ $s->tracking_no }} · {{ $s->subject }}</div><small class="text-muted">{{ $s->institution }}</small></div>
                            <small class="text-muted">{{ $s->updated_at->diffForHumans() }}</small>
                        </a>
                    @empty
                        <x-empty icon="bi-check-circle" title="Beklemede kalan kayıt yok" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
