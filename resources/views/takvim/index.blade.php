@extends('layouts.app')
@section('title', 'Kurumsal Takvim ve Kaynak Rezervasyonu')
@section('breadcrumb')
    <li class="breadcrumb-item">İdari Operasyon</li>
    <li class="breadcrumb-item active">Takvim ve Rezervasyon</li>
@endsection

@push('head')
<style>
    .cal-shell { display: grid; grid-template-columns: 240px minmax(0, 1fr) 290px; gap: 12px; }
    @media (max-width: 1199.98px) { .cal-shell { grid-template-columns: 1fr; } }
    .cal-grid-month { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border-top: 1px solid var(--border); border-left: 1px solid var(--border); }
    .cal-day-head { padding: 6px; font-size: .74rem; font-weight: 600; text-align: center; background: var(--background); border-right: 1px solid var(--border); border-bottom: 1px solid var(--border); }
    .cal-cell { min-height: 102px; padding: 6px; border-right: 1px solid var(--border); border-bottom: 1px solid var(--border); background: var(--card); transition: background .12s; }
    .cal-cell.out-month { opacity: .5; background: var(--background); }
    .cal-cell.is-today { box-shadow: inset 0 0 0 2px var(--primary); }
    .cal-pill { display: block; font-size: .71rem; padding: 2px 6px; border-radius: 5px; margin-bottom: 3px; color: #fff; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer; }
    .res-slot-busy { background: rgba(37,99,235,.14); border-left: 3px solid #2563EB; padding: 3px 6px; border-radius: 5px; font-size: .74rem; cursor: pointer; }
</style>
@endpush

@section('content')
@php
    $prevDate = match($viewMode) { 'hafta' => $anchor->copy()->subWeek()->toDateString(), 'gun', 'kaynak' => $anchor->copy()->subDay()->toDateString(), default => $anchor->copy()->subMonth()->toDateString() };
    $nextDate = match($viewMode) { 'hafta' => $anchor->copy()->addWeek()->toDateString(), 'gun', 'kaynak' => $anchor->copy()->addDay()->toDateString(), default => $anchor->copy()->addMonth()->toDateString() };
@endphp

<x-page-header title="Kurumsal Takvim ve Kaynak Rezervasyonu" :subtitle="$anchor->translatedFormat('F Y').' · Eğitim, proje, yazışma, FSMH, izin, bakım ve çakışma korumalı kaynak planlaması.'">
    <x-slot:actions>
        @can('takvim.create')
            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#newEventModal"><i class="bi bi-calendar-plus"></i>Yeni Etkinlik</button>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newResModal"><i class="bi bi-building-add"></i>Yeni Rezervasyon</button>
        @endcan
        @can('rapor.export')
            <a href="{{ route('takvim.export', ['format'=>'pdf', 'modul'=>$moduleFilter]) }}" class="btn btn-sm btn-light" title="PDF"><i class="bi bi-file-earmark-pdf text-danger"></i></a>
            <a href="{{ route('takvim.export', ['format'=>'xlsx', 'modul'=>$moduleFilter]) }}" class="btn btn-sm btn-light" title="Excel"><i class="bi bi-file-earmark-excel text-success"></i></a>
        @endcan
    </x-slot:actions>
</x-page-header>

@if($errors->has('reservation'))
    <div class="alert alert-danger py-2 small" id="reservationConflictAlert"><i class="bi bi-exclamation-octagon me-1"></i><strong>Rezervasyon Çakışması / Hatası:</strong> {{ $errors->first('reservation') }}</div>
@endif

{{-- Üst Navigasyon ve 5 Görünüm Seçici --}}
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-1 flex-wrap">
            <a href="{{ route('takvim.index', ['gorunum'=>$viewMode, 'tarih'=>now()->toDateString(), 'modul'=>$moduleFilter]) }}" class="btn btn-sm btn-light">Bugün</a>
            <a href="{{ route('takvim.index', ['gorunum'=>$viewMode, 'tarih'=>$prevDate, 'modul'=>$moduleFilter]) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-left"></i></a>
            <a href="{{ route('takvim.index', ['gorunum'=>$viewMode, 'tarih'=>$nextDate, 'modul'=>$moduleFilter]) }}" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a>
            <input type="date" value="{{ $anchor->toDateString() }}" class="form-control form-control-sm w-auto" onchange="window.location='{{ route('takvim.index', ['gorunum'=>$viewMode, 'modul'=>$moduleFilter]) }}&tarih='+this.value">
            <strong class="ms-2 small">{{ $anchor->translatedFormat('d F Y') }}</strong>
        </div>
        <div class="nav nav-pills-shadcn small">
            @foreach(['ay'=>'Ay', 'hafta'=>'Hafta', 'gun'=>'Gün', 'liste'=>'Liste', 'kaynak'=>'Kaynaklar'] as $vk=>$vl)
                <a class="nav-link {{ $viewMode===$vk ? 'active' : '' }}" href="{{ route('takvim.index', ['gorunum'=>$vk, 'tarih'=>$anchor->toDateString(), 'modul'=>$moduleFilter]) }}">{{ $vl }}</a>
            @endforeach
        </div>
    </div>
</div>

{{-- 3 Sütunlu Kurumsal Takvim Çalışma Alanı --}}
<div class="cal-shell mb-4">
    {{-- Sol Panel: Filtreler & Kategoriler --}}
    <div class="card h-100">
        <div class="card-header fw-semibold small"><i class="bi bi-funnel me-1"></i>Kategoriler & Filtreler</div>
        <form method="GET" class="card-body vstack gap-2 small">
            <input type="hidden" name="gorunum" value="{{ $viewMode }}">
            <input type="hidden" name="tarih" value="{{ $anchor->toDateString() }}">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Etkinlik veya kaynak ara…">
            <label class="form-label mb-0 mt-1 fw-semibold">Modül / Kategori</label>
            <select name="modul" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Tüm Kategoriler</option>
                @foreach(['egitim'=>'Eğitimler','rezervasyon'=>'Rezervasyonlar','proje'=>'Projeler','yazisma'=>'Yazışmalar','fsmh'=>'FSMH','ik'=>'İzin / Görevlendirme','bakim'=>'Demirbaş Bakım','genel'=>'Toplantı / Genel'] as $k=>$v)
                    <option value="{{ $k }}" @selected($moduleFilter===$k)>{{ $v }}</option>
                @endforeach
            </select>
            <label class="form-label mb-0 mt-1 fw-semibold">Kaynak Türü</label>
            <select name="kaynak_turu" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Tümü (Salon/Araç/Ekipman)</option>
                <option value="salon" @selected($resourceTypeFilter==='salon')>Salon / Mekân</option>
                <option value="arac" @selected($resourceTypeFilter==='arac')>Kurum Aracı</option>
                <option value="ekipman" @selected($resourceTypeFilter==='ekipman')>Ekipman</option>
            </select>
            <button class="btn btn-sm btn-primary mt-1" type="submit">Uygula</button>

            <div class="border-top pt-2 mt-2" style="border-color: var(--border) !important;">
                <div class="fw-semibold mb-1">Renk Göstergesi</div>
                <div class="d-flex flex-wrap gap-1">
                    <span class="badge" style="background:#16A34A">Eğitim</span>
                    <span class="badge" style="background:#0EA5E9">Rezervasyon</span>
                    <span class="badge" style="background:#7C3AED">Proje</span>
                    <span class="badge" style="background:#DC2626">Yazışma</span>
                    <span class="badge" style="background:#F59E0B">FSMH</span>
                    <span class="badge" style="background:#EA580C">Bakım</span>
                </div>
            </div>
        </form>
    </div>

    {{-- Merkez Alan: Seçili Görünüm --}}
    <div class="card overflow-hidden">
        @if($viewMode === 'ay')
            <div class="cal-grid-month">
                @foreach(['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'] as $dn)<div class="cal-day-head">{{ $dn }}</div>@endforeach
                @foreach($monthDays as $cell)
                    <div class="cal-cell {{ $cell['in_month'] ? '' : 'out-month' }} {{ $cell['is_today'] ? 'is-today' : '' }}" data-drop-date="{{ $cell['date'] }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ $cell['day'] }}</span>
                            @if($cell['events']->count() > 0)<span class="badge bg-light text-dark border" style="font-size:.65rem">{{ $cell['events']->count() }}</span>@endif
                        </div>
                        @foreach($cell['events']->take(3) as $ev)
                            <div class="cal-pill" style="background:{{ $ev['color'] }}"
                                 @if(!empty($ev['draggable'])) draggable="true" data-drag-event-id="{{ $ev['id'] }}" @endif
                                 onclick='showCalDetail(@json($ev))'>
                                {{ $ev['time'] }} {{ $ev['title'] }}
                            </div>
                        @endforeach
                        @if($cell['events']->count() > 3)
                            <div class="small text-muted" style="font-size:.68rem">+{{ $cell['events']->count() - 3 }} daha</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif($viewMode === 'hafta')
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0 small">
                    <thead><tr><th style="width:65px">Saat</th>@foreach($weekDays as $wd)<th class="{{ $wd['is_today'] ? 'table-primary' : '' }}">{{ $wd['label'] }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach(range(8, 18) as $h)
                        <tr>
                            <td class="text-muted text-nowrap">{{ sprintf('%02d:00', $h) }}</td>
                            @foreach($weekDays as $wd)
                                @php($slotEvs = $wd['events']->where('hour', $h))
                                <td style="min-width:110px">
                                    @foreach($slotEvs as $ev)
                                        <div class="cal-pill" style="background:{{ $ev['color'] }}" onclick='showCalDetail(@json($ev))'>{{ $ev['title'] }}</div>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($viewMode === 'gun')
            <div class="card-header fw-semibold small">{{ $anchor->translatedFormat('d F Y, l') }} — Saatlik Program</div>
            <div class="list-group list-group-flush">
                @forelse($dayEvents as $ev)
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small" onclick='showCalDetail(@json($ev))'>
                        <span><span class="badge me-2" style="background:{{ $ev['color'] }}">{{ strtoupper($ev['module']) }}</span><strong>{{ $ev['title'] }}</strong></span>
                        <span class="text-muted">{{ $ev['time'] }}</span>
                    </button>
                @empty
                    <div class="card-body"><x-empty icon="bi-calendar-event" title="Seçili gün için etkinlik bulunmuyor" /></div>
                @endforelse
            </div>
        @elseif($viewMode === 'kaynak')
            <div class="card-header fw-semibold small d-flex justify-content-between align-items-center">
                <span>Kaynak Zaman Çizelgesi — {{ $anchor->format('d.m.Y') }}</span>
                <span class="text-muted">Satır: Kaynak · Sütun: Saat (09:00–17:00)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0 small align-middle">
                    <thead>
                        <tr><th style="min-width:155px">Kaynak</th>@foreach($hours as $h)<th class="text-center">{{ sprintf('%02d:00', $h) }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                    @foreach($resourceMatrix as $resName => $slots)
                        <tr>
                            <td class="fw-semibold">{{ $resName }}</td>
                            @foreach($hours as $h)
                                @php($hit = $slots[$h])
                                <td class="text-center" style="min-width:84px">
                                    @if($hit)
                                        @php($hitPayload = ['is_reservation' => true, 'id' => $hit->id, 'title' => $hit->resource_name.': '.$hit->purpose, 'module' => 'rezervasyon', 'date' => $hit->start_at->toDateString(), 'time' => $hit->start_at->format('H:i').'-'.$hit->end_at->format('H:i'), 'location' => strtoupper($hit->resource_type), 'status' => $hit->status, 'requester' => $hit->requester?->name, 'participants' => $hit->participants_count, 'meta' => $hit->notes])
                                        <div class="res-slot-busy text-start" onclick='showCalDetail(@json($hitPayload))'>
                                            <div class="fw-semibold text-truncate" style="max-width:95px">{{ $hit->purpose }}</div>
                                            <div class="text-muted" style="font-size:.65rem">{{ $hit->status }}</div>
                                        </div>
                                    @else
                                        <span class="text-muted" style="font-size:.7rem">Boş</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-hover mb-0 small">
                    <thead><tr><th>Tarih / Saat</th><th>Modül</th><th>Başlık</th><th>Konum</th><th>Durum</th></tr></thead>
                    <tbody>
                    @forelse($events as $ev)
                        <tr style="cursor:pointer" onclick='showCalDetail(@json($ev))'>
                            <td class="text-nowrap">{{ $ev['date'] }} {{ $ev['time'] }}</td>
                            <td><span class="badge" style="background:{{ $ev['color'] }}">{{ strtoupper($ev['module']) }}</span></td>
                            <td class="fw-medium">{{ $ev['title'] }}</td>
                            <td class="text-muted">{{ $ev['location'] ?: '—' }}</td>
                            <td><x-badge tone="secondary">{{ $ev['status'] }}</x-badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="bi-calendar3" title="Kayıt bulunamadı" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Sağ Panel: Etkinlik / Rezervasyon Detayı --}}
    <div class="card h-100" id="calDetailPanel">
        <div class="card-header fw-semibold small"><i class="bi bi-info-circle me-1"></i>Seçili Kayıt Detayı</div>
        <div class="card-body small" id="calDetailBody">
            <x-empty icon="bi-cursor" title="Bir etkinlik veya rezervasyon seçin" text="Takvimdeki veya kaynak çizelgesindeki herhangi bir kayda tıkladığınızda ayrıntılar burada açılır." />
        </div>
    </div>
</div>

{{-- Rezervasyon Yönetimi Tablosu --}}
<div class="card">
    <div class="card-header fw-semibold">Kaynak Rezervasyonları ve Onay Listesi</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover small">
            <thead><tr><th>Kaynak</th><th>Tarih & Saat</th><th>Talep Eden / Amaç</th><th>Katılımcı</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse($reservations as $r)
                <tr>
                    <td><x-badge tone="secondary">{{ strtoupper($r->resource_type) }}</x-badge> <strong>{{ $r->resource_name }}</strong></td>
                    <td class="text-nowrap">{{ $r->start_at->format('d.m.Y H:i') }} → {{ $r->end_at->format('H:i') }}</td>
                    <td>{{ $r->requester?->name }}<div class="text-muted">{{ $r->purpose }}</div></td>
                    <td>{{ $r->participants_count ?: '—' }}@if($r->resource_capacity) / {{ $r->resource_capacity }} @endif</td>
                    <td><x-badge :tone="$r->status==='onaylandi'?'success':($r->status==='reddedildi'||$r->status==='iptal'?'danger':'warning')">{{ $r->status }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        @if($r->status === 'onay_bekliyor')
                            @can('takvim.approve')
                                <form method="POST" action="{{ route('takvim.reservation.decide', $r) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="onaylandi"><button class="btn btn-sm btn-success" type="submit">Onayla</button></form>
                                <form method="POST" action="{{ route('takvim.reservation.decide', $r) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="reddedildi"><button class="btn btn-sm btn-outline-danger" type="submit">Reddet</button></form>
                            @endcan
                        @endif
                        @if(in_array($r->status, ['onay_bekliyor', 'onaylandi'], true))
                            <form method="POST" action="{{ route('takvim.reservation.cancel', $r) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" type="submit">İptal</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-calendar-check" title="Rezervasyon kaydı yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Yeni Etkinlik Modalı --}}
<div class="modal fade" id="newEventModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route('takvim.event.store') }}" class="modal-content">
        @csrf
        <div class="modal-header"><h6 class="modal-title">Yeni Takvim Etkinliği</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-2">
            <div class="col-12"><label class="form-label small">Başlık *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">Kategori</label><select name="module" class="form-select form-select-sm"><option value="genel">Toplantı / Genel</option><option value="egitim">Eğitim</option><option value="proje">Proje</option></select></div>
            <div class="col-md-6"><label class="form-label small">Konum</label><input type="text" name="location" class="form-control form-control-sm" placeholder="Örn: Toplantı Salonu"></div>
            <div class="col-md-6"><label class="form-label small">Başlangıç *</label><input type="datetime-local" name="start_at" value="{{ $anchor->format('Y-m-d\T10:00') }}" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">Bitiş</label><input type="datetime-local" name="end_at" value="{{ $anchor->format('Y-m-d\T11:30') }}" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small">Açıklama</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm" type="submit">Etkinliği Kaydet</button></div>
    </form></div>
</div>

{{-- Yeni Kaynak Rezervasyonu Modalı --}}
<div class="modal fade" id="newResModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route('takvim.reservation.store') }}" class="modal-content">
        @csrf
        <div class="modal-header"><h6 class="modal-title">Yeni Kaynak Rezervasyonu (Çakışma Korumalı)</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-2">
            <div class="col-md-5"><label class="form-label small">Kaynak Türü *</label><select name="resource_type" class="form-select form-select-sm"><option value="salon">Salon / Mekân</option><option value="arac">Kurum Aracı</option><option value="ekipman">Ekipman</option></select></div>
            <div class="col-md-7"><label class="form-label small">Kaynak Adı *</label><input type="text" name="resource_name" list="defaultResourcesList" value="Konferans Salonu" class="form-control form-control-sm" required>
                <datalist id="defaultResourcesList">@foreach($defaultResources as $dr)<option value="{{ $dr['name'] }}">@endforeach</datalist>
            </div>
            <div class="col-md-6"><label class="form-label small">Başlangıç *</label><input type="datetime-local" name="start_at" value="{{ $anchor->format('Y-m-d\T09:00') }}" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">Bitiş *</label><input type="datetime-local" name="end_at" value="{{ $anchor->format('Y-m-d\T11:00') }}" class="form-control form-control-sm" required></div>
            <div class="col-md-8"><label class="form-label small">Kullanım Amacı *</label><input type="text" name="purpose" class="form-control form-control-sm" placeholder="Örn: Yapay Zeka Atölyesi" required></div>
            <div class="col-md-4"><label class="form-label small">Katılımcı Sayısı</label><input type="number" name="participants_count" value="15" min="1" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small">Notlar</label><textarea name="notes" rows="2" class="form-control form-control-sm"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm" type="submit">Rezervasyon Oluştur</button></div>
    </form></div>
</div>

{{-- Etkinlik Düzenleme Modalı --}}
<div class="modal fade" id="editEventModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" id="editEventForm" action="#" class="modal-content">
        @csrf @method('PUT')
        <div class="modal-header"><h6 class="modal-title">Takvim Etkinliğini Düzenle</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-2">
            <div class="col-12"><label class="form-label small">Başlık *</label><input type="text" name="title" id="editEvTitle" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">Kategori</label><select name="module" id="editEvModule" class="form-select form-select-sm"><option value="genel">Toplantı / Genel</option><option value="egitim">Eğitim</option><option value="proje">Proje</option></select></div>
            <div class="col-md-6"><label class="form-label small">Konum</label><input type="text" name="location" id="editEvLocation" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small">Başlangıç *</label><input type="datetime-local" name="start_at" id="editEvStart" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">Bitiş</label><input type="datetime-local" name="end_at" id="editEvEnd" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small">Açıklama</label><textarea name="description" id="editEvDesc" rows="2" class="form-control form-control-sm"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm" type="submit">Değişiklikleri Kaydet</button></div>
    </form></div>
</div>

<script>
function isSafeCalendarUrl(raw) {
    if (typeof raw !== 'string') return false;
    const u = raw.trim();
    if (!u || u.startsWith('//')) return false;
    if (u.startsWith('/')) return true;
    try {
        const parsed = new URL(u);
        return parsed.protocol === 'http:' || parsed.protocol === 'https:';
    } catch {
        return false;
    }
}

function showCalDetail(ev) {
    const body = document.getElementById('calDetailBody');
    if (!body) return;
    body.replaceChildren();

    const titleEl = document.createElement('div');
    titleEl.className = 'fw-semibold mb-1';
    titleEl.textContent = String(ev.title || '');

    const badges = document.createElement('div');
    badges.className = 'mb-2 d-flex gap-1 flex-wrap';
    const b1 = document.createElement('span'); b1.className = 'badge bg-secondary'; b1.textContent = String(ev.module || '').toUpperCase();
    const b2 = document.createElement('span'); b2.className = 'badge bg-info text-dark'; b2.textContent = String(ev.status || '');
    badges.append(b1, b2);

    const dl = document.createElement('dl');
    dl.className = 'row mb-2 small';
    const addRow = (k, v) => {
        if (v === undefined || v === null || v === '') return;
        const dt = document.createElement('dt'); dt.className = 'col-4 text-muted'; dt.textContent = k;
        const dd = document.createElement('dd'); dd.className = 'col-8'; dd.textContent = String(v);
        dl.append(dt, dd);
    };
    addRow('Tarih', ev.date || '—');
    addRow('Saat', ev.time || '—');
    addRow('Konum', ev.location || '—');
    addRow('Talep Eden', ev.requester);
    addRow('Katılımcı', ev.participants);
    addRow('Açıklama', ev.meta);

    body.append(titleEl, badges, dl);

    if (isSafeCalendarUrl(ev.url)) {
        const a = document.createElement('a');
        a.href = String(ev.url).trim();
        a.className = 'btn btn-sm btn-primary w-100 mb-2';
        a.textContent = 'İlgili Kaydı Aç';
        body.appendChild(a);
    }

    if (ev.is_calendar_event && ev.can_manage && ev.id) {
        const actions = document.createElement('div');
        actions.className = 'd-flex gap-1';

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-primary flex-grow-1';
        editBtn.textContent = 'Düzenle';
        editBtn.onclick = () => {
            document.getElementById('editEventForm').action = `/takvim/etkinlik/${ev.id}`;
            document.getElementById('editEvTitle').value = ev.title || '';
            document.getElementById('editEvModule').value = ev.module || 'genel';
            document.getElementById('editEvLocation').value = ev.location || '';
            document.getElementById('editEvStart').value = ev.start_input || '';
            document.getElementById('editEvEnd').value = ev.end_input || '';
            document.getElementById('editEvDesc').value = ev.meta || '';
            new bootstrap.Modal(document.getElementById('editEventModal')).show();
        };

        const delForm = document.createElement('form');
        delForm.method = 'POST';
        delForm.action = `/takvim/etkinlik/${ev.id}`;
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden'; csrfInput.name = '_token'; csrfInput.value = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden'; methodInput.name = '_method'; methodInput.value = 'DELETE';
        const delBtn = document.createElement('button');
        delBtn.type = 'submit'; delBtn.className = 'btn btn-sm btn-outline-danger'; delBtn.textContent = 'Sil';
        delForm.append(csrfInput, methodInput, delBtn);

        actions.append(editBtn, delForm);
        body.appendChild(actions);
    }
}

// Ay görünümü sürükle-bırak tarih taşıma
document.querySelectorAll('[data-drag-event-id]').forEach((el) => {
    el.addEventListener('dragstart', (e) => e.dataTransfer.setData('text/plain', el.dataset.dragEventId));
});
document.querySelectorAll('[data-drop-date]').forEach((cell) => {
    cell.addEventListener('dragover', (e) => e.preventDefault());
    cell.addEventListener('drop', async (e) => {
        e.preventDefault();
        const id = e.dataTransfer.getData('text/plain');
        if (!id) return;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch(`/takvim/etkinlik/${id}/tasi`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({ target_date: cell.dataset.dropDate }),
        });
        if (res.ok) {
            window.location.reload();
        } else {
            const err = await res.json().catch(() => ({}));
            alert(err.message || 'Bu etkinliği taşıma yetkiniz bulunmuyor.');
        }
    });
});
</script>
@endsection
