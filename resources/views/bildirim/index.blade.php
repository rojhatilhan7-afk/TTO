@extends('layouts.app')
@section('title', 'Merkezi Bildirim ve Hatırlatma Merkezi')
@section('breadcrumb')
    <li class="breadcrumb-item">Sistem</li>
    <li class="breadcrumb-item active">Bildirimler</li>
@endsection

@section('content')
<x-page-header title="Merkezi Bildirim ve Hatırlatma Merkezi" :subtitle="$unread.' okunmamış bildirim · Tarihli işlemler otomatik takip edilir.'">
    <x-slot:actions>
        @if($canManage)
            <form method="POST" action="{{ route('bildirim.run') }}" class="d-inline">@csrf
                <button class="btn btn-light btn-sm" type="submit"><i class="bi bi-arrow-repeat"></i>Hatırlatmaları Şimdi Tara</button>
            </form>
        @endif
        @if($unread > 0)
            <form method="POST" action="{{ route('bildirim.tumunu-oku') }}" class="d-inline">@csrf
                <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2-all"></i>Tümünü Okundu Yap</button>
            </form>
        @endif
    </x-slot:actions>
</x-page-header>

<ul class="nav nav-pills-shadcn mb-3">
    <li class="nav-item"><a class="nav-link {{ $activeTab === 'bildirimler' ? 'active' : '' }}" href="{{ route('bildirim.index', ['sekme' => 'bildirimler']) }}">Bildirimlerim ({{ $unread }})</a></li>
    <li class="nav-item"><a class="nav-link {{ $activeTab === 'tercihler' ? 'active' : '' }}" href="{{ route('bildirim.index', ['sekme' => 'tercihler']) }}">Bildirim Tercihlerim</a></li>
    @if($canManage)
        <li class="nav-item"><a class="nav-link {{ $activeTab === 'gecmis' ? 'active' : '' }}" href="{{ route('bildirim.index', ['sekme' => 'gecmis']) }}">Kurallar ve Gönderim Geçmişi</a></li>
    @endif
</ul>

@if($activeTab === 'tercihler')
    <form method="POST" action="{{ route('bildirim.tercihler') }}" class="card">
        @csrf
        <div class="card-header fw-semibold">Kullanıcı Bildirim Tercihleri</div>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead><tr><th>Kategori</th><th>Panel İçi</th><th>E-Posta (SMTP)</th><th>Tarayıcı Push</th><th>Not</th></tr></thead>
                <tbody>
                @foreach($rules as $r)
                    @php($p = $preferences->get($r->category))
                    <tr>
                        <td class="fw-medium">{{ $r->label }}</td>
                        <td>
                            <input type="checkbox" class="form-check-input" name="prefs[{{ $r->category }}][in_app]" value="1"
                                @checked($r->is_mandatory || ($p ? $p->in_app_enabled : true))
                                @disabled($r->is_mandatory)>
                        </td>
                        <td><input type="checkbox" class="form-check-input" name="prefs[{{ $r->category }}][email]" value="1" @checked($p?->email_enabled)></td>
                        <td><input type="checkbox" class="form-check-input" name="prefs[{{ $r->category }}][push]" value="1" @checked($p?->push_enabled)></td>
                        <td class="small text-muted">
                            @if($r->is_mandatory)<x-badge tone="danger">Zorunlu (Kapatılamaz)</x-badge>@else Hatırlatma günleri: {{ implode(', ', $r->days_before_json ?? []) }} @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <small class="text-muted">E-posta kanalı yalnızca aktif SMTP sunucusu yapılandırıldığında gönderilir.</small>
            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-save"></i>Tercihleri Kaydet</button>
        </div>
    </form>
@elseif($activeTab === 'gecmis' && $canManage)
    <div class="card mb-4">
        <div class="card-header fw-semibold">Otomatik Hatırlatma Kuralları (Scheduler)</div>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead><tr><th>Kategori</th><th>Hatırlatma Günleri (Önce)</th><th>Gecikme Tekrar (Gün)</th><th>Aktif</th><th class="text-end">Kaydet</th></tr></thead>
                <tbody>
                @foreach($rules as $r)
                    <tr>
                        <form method="POST" action="{{ route('bildirim.kurallar.update', $r) }}">
                            @csrf @method('PUT')
                            <td class="fw-medium small">{{ $r->label }}</td>
                            <td><input type="text" name="days_csv" value="{{ implode(',', $r->days_before_json ?? []) }}" class="form-control form-control-sm" style="max-width:200px"></td>
                            <td><input type="number" name="overdue_repeat_days" value="{{ $r->overdue_repeat_days }}" min="1" max="30" class="form-control form-control-sm" style="max-width:90px"></td>
                            <td>
                                <input type="hidden" name="notify_overdue" value="1">
                                <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($r->is_active) @disabled($r->is_mandatory)>
                            </td>
                            <td class="text-end"><button class="btn btn-sm btn-light" type="submit">Güncelle</button></td>
                        </form>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Merkezi Bildirim Gönderim Geçmişi</div>
        <div class="table-responsive">
            <table class="table table-modern table-hover">
                <thead><tr><th>Zaman</th><th>Alıcı</th><th>Kategori / Başlık</th><th>Planlanan</th><th>Kanal</th><th>Durum / Okunma</th><th>Hata</th></tr></thead>
                <tbody>
                @forelse($deliveries as $d)
                    <tr>
                        <td class="small text-nowrap text-muted">{{ $d->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="small">{{ $d->user?->name ?? '—' }}</td>
                        <td class="small">
                            <x-badge tone="secondary">{{ $d->category }}</x-badge>
                            <strong>{{ $d->title }}</strong>
                            <div class="text-muted">{{ \Illuminate\Support\Str::limit($d->body, 90) }}</div>
                        </td>
                        <td class="small text-nowrap">{{ $d->scheduled_date?->format('d.m.Y') }}</td>
                        <td><x-badge tone="info">{{ $d->channel }}</x-badge></td>
                        <td>
                            @php($stTone = match($d->status){'gonderildi'=>'success','basarisiz'=>'danger','iptal_edildi'=>'secondary',default=>'warning'})
                            <x-badge :tone="$stTone">{{ $d->status }}</x-badge>
                            @if($d->read_at)<div class="small text-success">Okundu</div>@endif
                        </td>
                        <td class="small text-danger">{{ $d->error_message ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="bi-bell" title="Henüz teslimat kaydı yok" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($deliveries->hasPages())<div class="card-footer">{{ $deliveries->links() }}</div>@endif
    </div>
@else
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Bildirim Listesi</span>
            <div class="btn-group btn-group-sm">
                <a href="{{ route('bildirim.index') }}" class="btn btn-light {{ request('durum') !== 'okunmamis' ? 'active' : '' }}">Tümü</a>
                <a href="{{ route('bildirim.index', ['durum' => 'okunmamis']) }}" class="btn btn-light {{ request('durum') === 'okunmamis' ? 'active' : '' }}">Okunmamış ({{ $unread }})</a>
            </div>
        </div>
        <div class="list-group list-group-flush">
            @forelse($notifications as $n)
                <a href="{{ route('bildirim.ac', $n->id) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-start {{ $n->read_at ? '' : 'bg-light' }}">
                    <span class="stat-icon tone-{{ $n->data['tone'] ?? 'primary' }}" style="width:36px;height:36px;border-radius:8px"><i class="bi {{ $n->data['icon'] ?? 'bi-bell' }}"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="{{ $n->read_at ? '' : 'fw-semibold' }}">{{ $n->data['title'] ?? 'Bildirim' }}</span>
                            <small class="text-muted text-nowrap">{{ $n->created_at->format('d.m.Y H:i') }}</small>
                        </div>
                        <div class="small text-muted mt-1">{{ $n->data['body'] ?? '' }}</div>
                        <div class="mt-1 d-flex gap-2 align-items-center">
                            @if(!empty($n->data['category']))<x-badge tone="secondary">{{ $n->data['category'] }}</x-badge>@endif
                            @if(!empty($n->data['priority']))<x-badge :tone="($n->data['priority'] === 'kritik' ? 'danger' : ($n->data['priority'] === 'yuksek' ? 'warning' : 'info'))">{{ $n->data['priority'] }}</x-badge>@endif
                            @if(!$n->read_at)<x-badge tone="primary">Okunmadı</x-badge>@endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="card-body"><x-empty icon="bi-bell-slash" title="Bildirim bulunmuyor" /></div>
            @endforelse
        </div>
        @if($notifications->hasPages())<div class="card-footer">{{ $notifications->links() }}</div>@endif
    </div>
@endif
@endsection
