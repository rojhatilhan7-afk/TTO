@extends('layouts.app')
@section('title', 'Yazışma Arşivi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">Arşiv</li>
@endsection

@section('content')
<x-page-header title="Yazışma Arşivi" subtitle="Sonuçlandırılan resmî yazılar, arşivlenen e-postalar ve evrak kayıtları." />

<div class="vstack gap-4">
    <div class="card">
        <div class="card-header">Sonuçlandırılan / İptal Edilen Resmî Yazılar ({{ $archivedOfficial->count() }})</div>
        <div class="table-responsive">
            <table class="table table-modern table-hover">
                <thead><tr><th>Takip No</th><th>Kurum</th><th>Konu</th><th>Durum</th><th>Güncelleme</th></tr></thead>
                <tbody>
                @forelse ($archivedOfficial as $item)
                    <tr>
                        <td><a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="fw-semibold">{{ $item->tracking_no }}</a></td>
                        <td>{{ $item->institution }}</td>
                        <td>{{ $item->subject }}</td>
                        <td><x-badge :tone="$item->status === 'sonuclandirildi' ? 'success' : 'secondary'">{{ $item->status_label }}</x-badge></td>
                        <td class="text-muted">{{ $item->updated_at->format('d.m.Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="bi-archive" title="Arşivlenmiş resmî yazı yok" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">Arşivlenen E-Postalar ({{ $archivedEmails->count() }})</div>
                <div class="list-group list-group-flush">
                    @forelse ($archivedEmails as $e)
                        <a href="{{ route('yazisma.eposta.show', $e) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <div><div class="fw-medium">{{ $e->subject }}</div><small class="text-muted">{{ $e->from_address }}</small></div>
                            <small class="text-muted">{{ $e->updated_at->format('d.m.Y') }}</small>
                        </a>
                    @empty
                        <x-empty icon="bi-archive" title="Arşivlenmiş e-posta yok" />
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">Arşivlenen Evrak Kayıtları ({{ $archivedRegisters->count() }})</div>
                <div class="list-group list-group-flush">
                    @forelse ($archivedRegisters as $r)
                        <a href="{{ route('yazisma.evrak.show', $r) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <div><div class="fw-medium">{{ $r->register_no }} · {{ $r->subject }}</div><small class="text-muted">{{ $r->institution }}</small></div>
                            <small class="text-muted">{{ $r->document_date->format('d.m.Y') }}</small>
                        </a>
                    @empty
                        <x-empty icon="bi-archive" title="Arşivlenmiş evrak yok" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
