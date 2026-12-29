@extends('layouts.app')
@section('title', $kullanici->name.' · Aktivite Zaman Çizelgesi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('denetim.index') }}">Denetim Merkezi</a></li>
    <li class="breadcrumb-item active">{{ $kullanici->name }}</li>
@endsection

@section('content')
<x-page-header :title="$kullanici->name.' — Aktivite ve Oturum Geçmişi'" :subtitle="($kullanici->role?->name ?? 'Rol yok').' · '.$kullanici->email" />

<div class="card mb-4">
    <div class="card-header fw-semibold">Oturum Geçmişi ({{ $sessions->count() }})</div>
    <div class="table-responsive">
        <table class="table table-modern">
            <thead><tr><th>Giriş</th><th>Çıkış / Son Aktivite</th><th>Süre</th><th>Cihaz / Tarayıcı</th><th>IP</th><th>Durum</th></tr></thead>
            <tbody>
            @forelse($sessions as $s)
                <tr>
                    <td class="small">{{ $s->logged_in_at?->format('d.m.Y H:i:s') }}</td>
                    <td class="small">{{ ($s->logged_out_at ?? $s->last_activity_at)?->format('d.m.Y H:i:s') }}</td>
                    <td class="small">{{ $s->duration_text }}</td>
                    <td class="small">{{ $s->browser }} / {{ $s->os }} ({{ $s->device_type }})</td>
                    <td class="small text-muted">{{ $s->ip_address }}</td>
                    <td><x-badge :tone="$s->live_status_tone">{{ $s->live_status_label }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-clock" title="Oturum kaydı yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header fw-semibold">İşlem Zaman Çizelgesi</div>
    <div class="list-group list-group-flush">
        @forelse($logs as $log)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-semibold small me-2">{{ $log->created_at?->format('d.m.Y H:i:s') }}</span>
                        <x-badge tone="secondary">{{ ucfirst($log->module) }}</x-badge>
                        <x-badge tone="info">{{ $log->action_label }}</x-badge>
                        <span class="ms-2 small">{{ $log->description }}</span>
                    </div>
                    <small class="text-muted">{{ $log->ip_address }}</small>
                </div>
            </div>
        @empty
            <div class="card-body"><x-empty icon="bi-activity" title="Aktivite kaydı yok" /></div>
        @endforelse
    </div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
</div>
@endsection
