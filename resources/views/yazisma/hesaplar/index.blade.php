@extends('layouts.app')
@section('title', 'E-Posta Hesapları ve Entegrasyon Ayarları')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">Hesaplar ve Ayarlar</li>
@endsection

@section('content')
<x-page-header title="E-Posta Hesapları ve Entegrasyon Ayarları" subtitle="Kurumsal posta kutusu bağlantıları, evrak numaralandırma kuralları ve hatırlatma parametreleri.">
    <x-slot:actions>
        <a href="{{ route('yazisma.hesaplar.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni E-Posta Hesabı</a>
    </x-slot:actions>
</x-page-header>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Bağlı E-Posta Hesapları</span>
        <small class="text-muted fw-normal">Parola ve OAuth tokenları şifreli saklanır; asla düz metin gösterilmez.</small>
    </div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Hesap</th><th>Sağlayıcı</th><th>Sunucu / OAuth</th><th>Durum</th><th>Son Senkronizasyon</th><th class="text-end">İşlemler</th></tr></thead>
            <tbody>
            @forelse ($accounts as $acc)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $acc->name }}</div>
                        <small class="text-muted">{{ $acc->email }}</small>
                    </td>
                    <td><x-badge tone="secondary">{{ \App\Models\EmailAccount::providers()[$acc->provider] ?? $acc->provider }}</x-badge></td>
                    <td class="small">
                        @if ($acc->provider === 'imap_smtp')
                            <div>IMAP: {{ $acc->imap_host ?: '—' }}:{{ $acc->imap_port ?: '—' }}</div>
                            <div>SMTP: {{ $acc->smtp_host ?: '—' }}:{{ $acc->smtp_port ?: '—' }}</div>
                        @else
                            OAuth: <x-badge :tone="$acc->oauth_status === 'connected' ? 'success' : 'warning'">{{ \App\Models\EmailAccount::oauthStatuses()[$acc->oauth_status] ?? $acc->oauth_status }}</x-badge>
                        @endif
                    </td>
                    <td>@if($acc->is_active)<x-badge tone="success">Aktif</x-badge>@else<x-badge tone="secondary">Pasif</x-badge>@endif</td>
                    <td class="small">
                        <div>{{ $acc->last_synced_at?->format('d.m.Y H:i') ?? 'Henüz senkronize edilmedi' }}</div>
                        @if ($acc->last_error)<small class="text-danger">{{ \Illuminate\Support\Str::limit($acc->last_error, 80) }}</small>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('yazisma.hesaplar.test', $acc) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="Bağlantıyı test et"><i class="bi bi-plug"></i> Test</button></form>
                        <form method="POST" action="{{ route('yazisma.hesaplar.sync', $acc) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="Senkronize et"><i class="bi bi-arrow-repeat"></i></button></form>
                        <a href="{{ route('yazisma.hesaplar.edit', $acc) }}" class="btn btn-sm btn-light btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                        <x-delete-form :action="route('yazisma.hesaplar.destroy', $acc)" message="Hesap silinecek: {{ $acc->email }}" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-envelope-at" title="Henüz e-posta hesabı tanımlanmadı" text="IMAP/SMTP, Gmail OAuth veya Microsoft 365 hesabı ekleyerek entegrasyonu başlatın." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@can('correspondence.settings')
<div class="card">
    <div class="card-header">Evrak Numaralandırma, Hatırlatma ve Resmî Entegrasyon Hazırlık Ayarları</div>
    <form method="POST" action="{{ route('yazisma.ayarlar.update') }}" class="card-body">
        @csrf @method('PUT')
        <div class="row g-3">
            <x-field name="incoming_prefix" label="Gelen Evrak Öneki" :value="$settings->incoming_prefix" col="col-md-3" required />
            <x-field name="outgoing_prefix" label="Giden Evrak Öneki" :value="$settings->outgoing_prefix" col="col-md-3" required />
            <x-field name="expected_prefix" label="Beklenen Yazı Öneki" :value="$settings->expected_prefix" col="col-md-3" required />
            <x-field name="official_outgoing_prefix" label="Gönderilen Yazı Öneki" :value="$settings->official_outgoing_prefix" col="col-md-3" required />
            <x-field name="sequence_padding" type="number" label="Sıra Basamak Sayısı" :value="$settings->sequence_padding" min="3" max="8" col="col-md-3" required />
            <x-field name="include_year" type="select" label="Numarada Yıl Bulunsun" :options="[1 => 'Evet (Örn: GEL-2026-00001)', 0 => 'Hayır']" :value="$settings->include_year ? 1 : 0" col="col-md-3" required />
            <x-field name="reminder_days_before" type="number" label="Son Tarih Öncesi Hatırlatma (Gün)" :value="$settings->reminder_days_before" min="1" max="30" col="col-md-3" required />
            <x-field name="reminder_interval_hours" type="number" label="Tekrar Hatırlatma Aralığı (Saat)" :value="$settings->reminder_interval_hours" min="1" max="168" col="col-md-3" required />
            <x-field name="stale_days" type="number" label="İşlem Görmeyen Süre Eşiği (Gün)" :value="$settings->stale_days" min="1" max="90" col="col-md-3" required />
            <x-field name="e_signature_provider" label="E-İmza Sağlayıcı (Hazırlık)" :value="$settings->e_signature_provider" placeholder="Kurum belirlediğinde girilir" col="col-md-3" />
            <x-field name="kep_provider" label="KEP Sağlayıcı (Hazırlık)" :value="$settings->kep_provider" placeholder="Örn: PTT KEP / TÜRKKEP" col="col-md-3" />
            <x-field name="uets_provider" label="UETS Sağlayıcı (Hazırlık)" :value="$settings->uets_provider" placeholder="Entegrasyon hazırlık" col="col-md-3" />
            <x-field name="numbering_note" type="textarea" label="Kurumsal Numaralandırma ve Tebligat Notu" :value="$settings->numbering_note" col="col-12" rows="2" />
        </div>
        <button class="btn btn-primary mt-3" type="submit">Ayarları Kaydet</button>
    </form>
</div>
@endcan
@endsection
