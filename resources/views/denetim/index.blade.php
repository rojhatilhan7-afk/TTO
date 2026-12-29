@extends('layouts.app')
@section('title', 'Sistem Denetimi ve Kullanıcı Aktiviteleri')
@section('breadcrumb')
    <li class="breadcrumb-item">Sistem</li>
    <li class="breadcrumb-item active">Denetim Merkezi</li>
@endsection

@section('content')
<x-page-header title="Sistem Denetimi ve Kullanıcı Aktiviteleri" subtitle="Gerçek zamanlı oturum takibi, alan bazlı değişiklik geçmişi, güvenlik olayları ve hash zinciri bütünlük kontrolü.">
    <x-slot:actions>
        @can('audit.export')
            <a href="{{ route('denetim.export', array_merge(['format' => 'pdf'], request()->query())) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-pdf text-danger"></i>PDF Dışa Aktar</a>
            <a href="{{ route('denetim.export', array_merge(['format' => 'xlsx'], request()->query())) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel text-success"></i>Excel Dışa Aktar</a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- 7 Üst Canlı İstatistik --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-broadcast" label="Çevrimiçi" :value="$stats['online_users']" tone="success" /></div>
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-box-arrow-in-right" label="Bugün Giriş" :value="$stats['today_logins']" /></div>
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-activity" label="Bugün İşlem" :value="$stats['today_actions']" /></div>
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-shield-exclamation" label="Başarısız Giriş" :value="$stats['failed_logins']" :tone="$stats['failed_logins'] > 0 ? 'danger' : 'secondary'" /></div>
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-ban" label="Yetkisiz Erişim" :value="$stats['access_denied']" :tone="$stats['access_denied'] > 0 ? 'warning' : 'secondary'" /></div>
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-people" label="24s Aktif" :value="$stats['active_24h']" /></div>
    <div class="col-6 col-md-4 col-xl"><x-stat-card icon="bi-window-stack" label="Açık Oturum" :value="$stats['open_sessions']" /></div>
</div>

@if($integrity)
    <div class="alert alert-{{ $integrity['valid'] ? 'success' : 'danger' }} py-2 small mb-4">
        <i class="bi bi-shield-lock me-1"></i>
        <strong>Denetim Log Bütünlüğü (SHA-256 Hash Zinciri):</strong>
        @if($integrity['valid'])
            Doğrulandı ({{ $integrity['checked'] }} kayıt kontrol edildi, müdahale tespit edilmedi).
        @else
            UYARI: #{{ $integrity['broken_id'] }} numaralı kayıtta bütünlük bozulması tespit edildi!
        @endif
    </div>
@endif

{{-- Canlı Kullanıcılar ve Oturumlar --}}
<div class="card mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-broadcast me-1 text-success"></i>Canlı Kullanıcılar ve Oturum Takibi</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Kullanıcı / Rol</th><th>Giriş</th><th>Son Aktivite</th><th>Aktif Modül</th><th>Süre</th><th>Cihaz / IP</th><th>Durum</th><th class="text-end">Geçmiş</th></tr></thead>
            <tbody>
            @forelse($sessions as $s)
                <tr>
                    <td>
                        <div class="fw-semibold small">{{ $s->user?->name ?? '—' }}</div>
                        <div class="small text-muted">{{ $s->user?->role?->name ?? '—' }} · {{ $s->user?->email }}</div>
                    </td>
                    <td class="small text-nowrap">{{ $s->logged_in_at?->format('d.m.Y H:i') }}</td>
                    <td class="small text-nowrap">{{ $s->last_activity_at?->diffForHumans() }}</td>
                    <td><x-badge tone="secondary">{{ $s->current_module ?: '—' }}</x-badge></td>
                    <td class="small text-nowrap">{{ $s->duration_text }}</td>
                    <td class="small text-muted">{{ $s->browser }} / {{ $s->os }} ({{ $s->device_type }})<div>{{ $s->ip_address }}</div></td>
                    <td><x-badge :tone="$s->live_status_tone">{{ $s->live_status_label }}</x-badge></td>
                    <td class="text-end">
                        @if($s->user)
                            <a href="{{ route('denetim.user', $s->user) }}" class="btn btn-sm btn-light">Zaman Çizelgesi</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="bi-people" title="Aktif oturum kaydı yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Son Sistem Aktiviteleri (Önceki -> Sonraki Alan Farkları ile) --}}
<div class="card mb-4">
    <div class="card-header fw-semibold">Son Sistem Aktiviteleri ve Değişiklik Geçmişi</div>
    <form method="GET" class="filter-bar">
        <select name="user_id" class="form-select"><option value="">Tüm kullanıcılar</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected((int)request('user_id')===$u->id)>{{ $u->name }}</option>@endforeach</select>
        <select name="module" class="form-select"><option value="">Tüm modüller</option>@foreach($modules as $m)<option value="{{ $m }}" @selected(request('module')===$m)>{{ ucfirst($m) }}</option>@endforeach</select>
        <select name="action" class="form-select"><option value="">Tüm işlemler</option>@foreach($actions as $k=>$v)<option value="{{ $k }}" @selected(request('action')===$k)>{{ $v }}</option>@endforeach</select>
        <select name="result" class="form-select"><option value="">Tüm sonuçlar</option><option value="basarili" @selected(request('result')==='basarili')>Başarılı</option><option value="basarisiz" @selected(request('result')==='basarisiz')>Başarısız</option><option value="reddedildi" @selected(request('result')==='reddedildi')>Reddedildi</option></select>
        <input type="date" name="from" value="{{ request('from') }}" class="form-control">
        <input type="date" name="to" value="{{ request('to') }}" class="form-control">
        <button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i>Filtrele</button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Tarih / Saat</th><th>Kullanıcı</th><th>Modül / İşlem</th><th>Açıklama ve Alan Değişiklikleri (Önce → Sonra)</th><th>IP</th><th>Sonuç</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="small text-nowrap text-muted">{{ $log->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td class="small">
                        @if($log->user_id)<a href="{{ route('denetim.user', $log->user_id) }}" class="fw-semibold">{{ $log->user_name }}</a>@else {{ $log->user_name ?? 'Sistem' }} @endif
                        @if($log->role_name)<div class="text-muted">{{ $log->role_name }}</div>@endif
                    </td>
                    <td class="small"><x-badge tone="secondary">{{ ucfirst($log->module) }}</x-badge> <x-badge tone="info">{{ $log->action_label }}</x-badge></td>
                    <td class="small">
                        <div>{{ $log->description }}</div>
                        @if(!empty($log->old_values) || !empty($log->new_values))
                            <div class="mt-1 p-2 rounded bg-light text-dark small">
                                @foreach($log->new_values ?? [] as $field => $newVal)
                                    @php($oldVal = $log->old_values[$field] ?? null)
                                    <div><strong>{{ $field }}:</strong> <span class="text-muted">{{ is_scalar($oldVal) ? ($oldVal ?: '—') : json_encode($oldVal, JSON_UNESCAPED_UNICODE) }}</span> → <span class="text-success fw-medium">{{ is_scalar($newVal) ? ($newVal ?: '—') : json_encode($newVal, JSON_UNESCAPED_UNICODE) }}</span></div>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="small text-muted text-nowrap">{{ $log->ip_address ?: '—' }}</td>
                    <td>
                        @php($rTone = match($log->result ?? 'basarili'){'basarisiz'=>'danger','reddedildi'=>'warning',default=>'success'})
                        <x-badge :tone="$rTone">{{ $log->result ?? 'basarili' }}</x-badge>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-clock-history" title="Kayıt bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
</div>

{{-- Güvenlik Olayları --}}
<div class="card">
    <div class="card-header fw-semibold text-danger"><i class="bi bi-shield-exclamation me-1"></i>Güvenlik Olayları ({{ $securityEvents->count() }})</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>Olay</th><th>Açıklama</th><th>IP</th><th>Sonuç</th></tr></thead>
            <tbody>
            @forelse($securityEvents as $ev)
                <tr>
                    <td class="small text-nowrap">{{ $ev->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td class="small">{{ $ev->user_name ?? 'Misafir' }}</td>
                    <td><x-badge tone="danger">{{ $ev->action_label }}</x-badge></td>
                    <td class="small">{{ $ev->description }}</td>
                    <td class="small text-muted">{{ $ev->ip_address }}</td>
                    <td><x-badge tone="warning">{{ $ev->result ?? '—' }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-shield-check" title="Güvenlik olayı kaydedilmedi" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
