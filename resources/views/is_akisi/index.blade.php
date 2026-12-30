@extends('layouts.app')
@section('title', 'Görsel İş Akışı ve Onay Otomasyonu')
@section('breadcrumb')
    <li class="breadcrumb-item">İdari Operasyon</li>
    <li class="breadcrumb-item active">İş Akışı Tasarımcısı</li>
@endsection

@push('head')
<style>
    .wf-shell { display: grid; grid-template-columns: 235px minmax(0, 1fr) 280px; gap: 12px; min-height: 620px; }
    @media (max-width: 1199.98px) { .wf-shell { grid-template-columns: 1fr; } }
    .wf-panel { background: var(--card); border: 1px solid var(--border); border-radius: 10px; display: flex; flex-direction: column; overflow: hidden; }
    .wf-panel-head { padding: 10px 12px; border-bottom: 1px solid var(--border); font-weight: 600; font-size: .82rem; display: flex; justify-content: space-between; align-items: center; }
    .wf-palette-body { padding: 10px; overflow-y: auto; max-height: 580px; }
    .wf-cat-title { font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted-foreground); margin: 10px 0 6px; font-weight: 600; }
    .wf-palette-item { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border: 1px solid var(--border); border-radius: 7px; font-size: .78rem; margin-bottom: 5px; cursor: grab; background: var(--background); transition: border-color .15s, transform .1s; user-select: none; }
    .wf-palette-item:hover { border-color: var(--primary); transform: translateX(2px); }
    .wf-canvas-wrap { position: relative; background: var(--background); background-image: radial-gradient(var(--border) 1px, transparent 1px); background-size: 18px 18px; overflow: hidden; flex: 1; min-height: 580px; }
    .wf-stage { position: absolute; inset: 0; transform-origin: 0 0; }
    .wf-svg { position: absolute; inset: 0; width: 2200px; height: 1400px; pointer-events: none; overflow: visible; }
    .wf-node { position: absolute; min-width: 175px; max-width: 220px; background: var(--card); border: 1.5px solid var(--border); border-radius: 10px; padding: 8px 10px; box-shadow: 0 2px 6px rgba(15,23,42,.06); cursor: move; user-select: none; z-index: 2; }
    .wf-node.selected { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,.18); }
    .wf-node.cat-temel { border-left: 4px solid #2563EB; }
    .wf-node.cat-onay { border-left: 4px solid #16A34A; }
    .wf-node.cat-kosul { border-left: 4px solid #F59E0B; border-radius: 14px; }
    .wf-node.cat-modul { border-left: 4px solid #7C3AED; }
    .wf-node.live-done { border-color: #16A34A; background: rgba(22,163,74,.08); }
    .wf-node.live-active { border-color: #2563EB; box-shadow: 0 0 0 4px rgba(37,99,235,.25); }
    .wf-node.live-error { border-color: #DC2626; background: rgba(220,38,38,.08); }
    .wf-port { width: 11px; height: 11px; border-radius: 50%; background: var(--card); border: 2px solid var(--primary); position: absolute; left: 50%; transform: translateX(-50%); cursor: crosshair; z-index: 4; }
    .wf-port-in { top: -6px; }
    .wf-port-out { bottom: -6px; }
    .wf-minimap { position: absolute; right: 10px; bottom: 10px; width: 150px; height: 96px; background: var(--card); border: 1px solid var(--border); border-radius: 8px; opacity: .92; z-index: 5; pointer-events: none; }
</style>
@endpush

@section('content')
<x-page-header title="Görsel İş Akışı ve Onay Otomasyonu" subtitle="Düğüm tabanlı sürükle-bırak iş akışı tasarımcısı, koşullu dallanma, sürümlendirme ve canlı onay yürütme.">
    <x-slot:actions>
        <div class="d-flex flex-wrap gap-1 align-items-center">
            <select class="form-select form-select-sm w-auto" onchange="window.location='{{ route('is_akisi.index') }}?akis='+this.value">
                @foreach($definitions as $d)
                    <option value="{{ $d->id }}" @selected($activeDef && $activeDef->id === $d->id)>{{ $d->name }} (v{{ $d->version }} · {{ $d->status }})</option>
                @endforeach
            </select>
            @can('is_akisi.manage')
                <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#newWfModal"><i class="bi bi-plus-lg"></i>Yeni Akış</button>
            @endcan
        </div>
    </x-slot:actions>
</x-page-header>

{{-- Üst Durum Özeti --}}
<div class="row g-2 mb-3">
    <div class="col-6 col-md-2"><x-stat-card icon="bi-diagram-3" label="Tüm Akışlar" :value="$counts['all_defs']" /></div>
    <div class="col-6 col-md-2"><x-stat-card icon="bi-broadcast" label="Yayında" :value="$counts['published']" tone="success" /></div>
    <div class="col-6 col-md-2"><x-stat-card icon="bi-pencil-square" label="Taslaklar" :value="$counts['drafts']" /></div>
    <div class="col-6 col-md-2"><x-stat-card icon="bi-hourglass-split" label="Devam Eden" :value="$counts['running']" tone="warning" /></div>
    <div class="col-6 col-md-2"><x-stat-card icon="bi-check2-circle" label="Tamamlanan" :value="$counts['approved']" tone="success" /></div>
    <div class="col-6 col-md-2"><x-stat-card icon="bi-x-octagon" label="Red / Geciken" :value="$counts['rejected'] + $counts['overdue']" :tone="($counts['rejected']+$counts['overdue'])>0?'danger':'secondary'" /></div>
</div>

@if($activeDef)
{{-- Üst Araç Çubuğu --}}
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-1 align-items-center">
            @can('is_akisi.manage')
                <button type="button" class="btn btn-sm btn-primary" id="wfSaveBtn"><i class="bi bi-save"></i>Kaydet</button>
                <button type="button" class="btn btn-sm btn-light" id="wfDraftBtn">Taslak</button>
                <button type="button" class="btn btn-sm btn-success" id="wfPublishBtn"><i class="bi bi-rocket-takeoff"></i>Yayına Al</button>
                <form method="POST" action="{{ route('is_akisi.definitions.clone', $activeDef) }}" class="d-inline">@csrf
                    <button type="submit" class="btn btn-sm btn-light" data-no-lock>Farklı Kaydet</button>
                </form>
            @endcan
            <span class="vr mx-1"></span>
            <button type="button" class="btn btn-sm btn-light" id="wfUndoBtn" title="Geri Al"><i class="bi bi-arrow-counterclockwise"></i></button>
            <button type="button" class="btn btn-sm btn-light" id="wfRedoBtn" title="Yinele"><i class="bi bi-arrow-clockwise"></i></button>
            <button type="button" class="btn btn-sm btn-light" id="wfAutoLayoutBtn" title="Otomatik Hizala"><i class="bi bi-grid-3x3-gap"></i>Hizala</button>
            <button type="button" class="btn btn-sm btn-light" id="wfZoomIn" title="Yakınlaştır"><i class="bi bi-zoom-in"></i></button>
            <button type="button" class="btn btn-sm btn-light" id="wfZoomOut" title="Uzaklaştır"><i class="bi bi-zoom-out"></i></button>
            <button type="button" class="btn btn-sm btn-light" id="wfFitBtn" title="Ekrana Sığdır"><i class="bi bi-arrows-fullscreen"></i></button>
            @can('is_akisi.manage')
                <button type="button" class="btn btn-sm btn-outline-primary" id="wfTestRunBtn"><i class="bi bi-play-circle"></i>Test Çalıştır</button>
            @endcan
        </div>
        <div class="small text-muted d-flex align-items-center gap-2">
            <span id="wfSaveStatus">v{{ $activeDef->version }} · {{ strtoupper($activeDef->status) }}</span>
            @if($activeInstance)
                <x-badge tone="info">Canlı Süreç #{{ $activeInstance->id }}: {{ $activeInstance->subject_label }}</x-badge>
            @endif
        </div>
    </div>
</div>

{{-- 3 Sütunlu Görsel İş Akışı Editörü --}}
<div class="wf-shell mb-4">
    {{-- Sol Panel: Düğüm Kütüphanesi --}}
    <div class="wf-panel" id="wfNodeLibrary">
        <div class="wf-panel-head"><span><i class="bi bi-boxes me-1"></i>Düğüm Kütüphanesi</span><span class="small text-muted">Sürükle / Tıkla</span></div>
        <div class="wf-palette-body">
            @php
                $palette = [
                    'Temel Düğümler' => [
                        ['start','temel','bi-play-circle','Başlangıç'],
                        ['end','temel','bi-stop-circle','Bitiş'],
                        ['action','temel','bi-gear','İşlem'],
                        ['wait','temel','bi-clock','Bekleme'],
                        ['notify','temel','bi-bell','Bildirim'],
                        ['record_create','temel','bi-file-plus','Kayıt Oluşturma'],
                        ['record_update','temel','bi-pencil-square','Kayıt Güncelleme'],
                    ],
                    'Onay Düğümleri' => [
                        ['approve_manager','onay','bi-person-check','Yönetici Onayı'],
                        ['approve_unit','onay','bi-people','Birim Sorumlusu Onayı'],
                        ['approve_multi','onay','bi-check2-all','Çoklu Onay'],
                        ['approve_seq','onay','bi-list-ol','Sıralı Onay'],
                        ['approve_parallel','onay','bi-diagram-2','Paralel Onay (Tekli Geçiş)'],
                        ['reject','onay','bi-x-circle','Ret'],
                        ['revision_request','onay','bi-arrow-return-left','Revizyon Talebi'],
                    ],
                    'Koşul Düğümleri' => [
                        ['cond_yesno','kosul','bi-signpost-split','Evet / Hayır'],
                        ['cond_amount','kosul','bi-currency-exchange','Tutar Koşulu'],
                        ['cond_doc_type','kosul','bi-file-earmark-ruled','Belge Türü Koşulu'],
                        ['cond_role','kosul','bi-shield-check','Kullanıcı Rolü'],
                        ['cond_date','kosul','bi-calendar-event','Tarih Koşulu'],
                        ['cond_module','kosul','bi-grid','Modül Koşulu'],
                        ['cond_custom','kosul','bi-code-slash','Özel Koşul'],
                    ],
                    'Kurumsal Modüller' => [
                        ['mod_egitim','modul','bi-mortarboard','Eğitim'],
                        ['mod_destek','modul','bi-headset','Destek Hizmetleri'],
                        ['mod_girisimcilik','modul','bi-rocket-takeoff','Girişimcilik'],
                        ['mod_usi','modul','bi-buildings','ÜSİ İş Birliği'],
                        ['mod_fsmh','modul','bi-lightbulb','FSMH'],
                        ['mod_demirbas','modul','bi-laptop','Demirbaş'],
                        ['mod_finans','modul','bi-cash-stack','Finans'],
                        ['mod_ik','modul','bi-people','İnsan Kaynakları'],
                        ['mod_proje','modul','bi-kanban','Projeler'],
                        ['mod_studyo','modul','bi-file-earmark-richtext','Belge Stüdyosu'],
                    ],
                ];
            @endphp
            @foreach($palette as $group => $items)
                <div class="wf-cat-title">{{ $group }}</div>
                @foreach($items as [$type, $cat, $icon, $lbl])
                    <div class="wf-palette-item" draggable="true" data-add-type="{{ $type }}" data-add-cat="{{ $cat }}" data-add-label="{{ $lbl }}">
                        <i class="bi {{ $icon }} text-primary"></i><span>{{ $lbl }}</span>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- Merkez: Geniş Etkileşimli Canvas + Mini Harita --}}
    <div class="wf-panel">
        <div class="wf-panel-head">
            <span><i class="bi bi-bezier2 me-1"></i>{{ $activeDef->name }}</span>
            <span class="small text-muted" id="wfHintText">Bağlantı kurmak için alt noktadan üst noktaya tıklayın · Çift tıkla etiket düzenle</span>
        </div>
        <div class="wf-canvas-wrap" id="wfCanvasWrap">
            <div class="wf-stage" id="wfStage">
                <svg class="wf-svg" id="wfSvg">
                    <defs>
                        <marker id="wfArrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                            <path d="M 0 1 L 10 5 L 0 9 z" fill="#64748B"></path>
                        </marker>
                    </defs>
                </svg>
                <div id="wfNodesLayer"></div>
            </div>
            <svg class="wf-minimap" id="wfMiniMap" viewBox="0 0 1000 760"></svg>
        </div>
    </div>

    {{-- Sağ Panel: Düğüm Özellikleri --}}
    <div class="wf-panel" id="wfInspector">
        <div class="wf-panel-head"><span><i class="bi bi-sliders me-1"></i>Düğüm Özellikleri</span></div>
        <div class="p-3 overflow-y-auto small" id="wfInspectorBody">
            <p class="text-muted mb-2">Düzenlemek için çalışma alanındaki bir düğüme tıklayın.</p>
            <div class="border-top pt-2 mt-2" style="border-color: var(--border) !important;">
                <div class="fw-semibold mb-1">Akış Bilgileri</div>
                <label class="form-label small mb-1">Akış Adı</label>
                <input type="text" id="wfDefName" value="{{ $activeDef->name }}" class="form-control form-control-sm mb-2">
                <label class="form-label small mb-1">İlgili Modül</label>
                <input type="text" id="wfDefModule" value="{{ $activeDef->module }}" class="form-control form-control-sm mb-2">
                <label class="form-label small mb-1">Açıklama</label>
                <textarea id="wfDefDesc" rows="2" class="form-control form-control-sm">{{ $activeDef->description }}</textarea>
            </div>
            <div class="border-top pt-2 mt-3" style="border-color: var(--border) !important;">
                <div class="fw-semibold mb-1">Sürüm Geçmişi ({{ count($activeDef->versions_json ?? []) }})</div>
                @forelse(array_reverse($activeDef->versions_json ?? []) as $ver)
                    <div class="text-muted py-1 border-bottom d-flex justify-content-between align-items-center gap-1" style="border-color: var(--border) !important;">
                        <span>v{{ $ver['version'] }} · {{ $ver['saved_at'] }} ({{ $ver['saved_by'] }})</span>
                        @can('is_akisi.manage')
                            @if(!empty($ver['graph_json']))
                                <form method="POST" action="{{ route('is_akisi.definitions.restore', $activeDef) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="version" value="{{ $ver['version'] }}">
                                    <button type="submit" class="btn btn-xs btn-light py-0 px-1" style="font-size:.68rem" title="Bu sürümü yeni taslak olarak geri yükle">Geri Yükle</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                @empty
                    <div class="text-muted">İlk sürüm (v{{ $activeDef->version }})</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif

{{-- Canlı İş Akışı Süreçleri ve Hızlı Başlatma --}}
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="nav nav-pills-shadcn small">
            <a class="nav-link {{ $instFilter==='all'?'active':'' }}" href="{{ route('is_akisi.index', ['akis'=>$activeDef?->id]) }}">Tümü</a>
            <a class="nav-link {{ $instFilter==='devam'?'active':'' }}" href="{{ route('is_akisi.index', ['akis'=>$activeDef?->id, 'surec_durum'=>'devam']) }}">Devam Edenler ({{ $counts['running'] }})</a>
            <a class="nav-link {{ $instFilter==='onaylandi'?'active':'' }}" href="{{ route('is_akisi.index', ['akis'=>$activeDef?->id, 'surec_durum'=>'onaylandi']) }}">Tamamlanan ({{ $counts['approved'] }})</a>
            <a class="nav-link {{ $instFilter==='reddedildi'?'active':'' }}" href="{{ route('is_akisi.index', ['akis'=>$activeDef?->id, 'surec_durum'=>'reddedildi']) }}">Reddedilen ({{ $counts['rejected'] }})</a>
            <a class="nav-link {{ $instFilter==='geciken'?'active':'' }}" href="{{ route('is_akisi.index', ['akis'=>$activeDef?->id, 'surec_durum'=>'geciken']) }}">Süresi Geçen ({{ $counts['overdue'] }})</a>
        </div>
        @can('is_akisi.manage')
        @if($activeDef)
        <form method="POST" action="{{ route('is_akisi.start') }}" class="d-flex flex-wrap gap-1">
            @csrf
            <input type="hidden" name="workflow_definition_id" value="{{ $activeDef->id }}">
            <input type="text" name="subject_label" class="form-control form-control-sm" style="width:210px" placeholder="Süreç konusu (ör. Bütçe Onayı)" required>
            <input type="number" name="tutar" class="form-control form-control-sm" style="width:110px" placeholder="Tutar (TL)" min="0" step="0.01">
            <button class="btn btn-sm btn-primary text-nowrap" type="submit"><i class="bi bi-play-fill"></i>Süreç Başlat</button>
        </form>
        @endif
        @endcan
    </div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Süreç / Akış</th><th>Aktif Düğüm</th><th>Başlatan</th><th>Son Tarih</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse($instances as $i)
                <tr>
                    <td class="small">
                        <a href="{{ route('is_akisi.index', ['surec' => $i->id]) }}" class="fw-semibold">{{ $i->subject_label }}</a>
                        <div class="text-muted">{{ $i->definition?->name }} (v{{ $i->definition_version }})</div>
                    </td>
                    <td><x-badge tone="info">Adım {{ $i->current_step }} · {{ $i->current_node_id ?: '—' }}</x-badge></td>
                    <td class="small">{{ $i->starter?->name ?? '—' }}</td>
                    <td class="small text-nowrap">{{ $i->due_at?->format('d.m.Y') ?? '—' }}</td>
                    <td>
                        @php($t = match($i->status){'onaylandi'=>'success','reddedildi'=>'danger',default=>'warning'})
                        <x-badge :tone="$t">{{ $i->status }}</x-badge>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('is_akisi.index', ['surec' => $i->id]) }}" class="btn btn-sm btn-light">Şemada Gör</a>
                        @if($i->status === 'devam_ediyor')
                            @can('is_akisi.approve')
                                <form method="POST" action="{{ route('is_akisi.decide', $i) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="onayla"><button class="btn btn-sm btn-success" type="submit">Onayla</button></form>
                                <form method="POST" action="{{ route('is_akisi.decide', $i) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="revizyon"><button class="btn btn-sm btn-warning" type="submit">Revizyon</button></form>
                                <form method="POST" action="{{ route('is_akisi.decide', $i) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="reddet"><button class="btn btn-sm btn-outline-danger" type="submit">Reddet</button></form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-diagram-3" title="Henüz süreç bulunmuyor" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Yeni İş Akışı Modalı --}}
<div class="modal fade" id="newWfModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route('is_akisi.definitions.store') }}" class="modal-content">
        @csrf
        <div class="modal-header"><h6 class="modal-title">Yeni İş Akışı Oluştur</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body vstack gap-2">
            <input type="text" name="name" class="form-control" placeholder="İş akışı adı *" required>
            <input type="text" name="module" class="form-control" placeholder="Modül (egitim, proje, finans, demirbas…)" value="egitim" required>
            <textarea name="description" rows="2" class="form-control" placeholder="Açıklama"></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm" type="submit">Taslak Oluştur ve Aç</button></div>
    </form></div>
</div>

@if($activeDef)
{{-- İzole Test Simülasyonu Modalı --}}
<div class="modal fade" id="wfTestModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h6 class="modal-title"><i class="bi bi-play-circle me-1"></i>İzole İş Akışı Simülasyonu</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2 mb-3">
                <div class="col-md-3"><label class="form-label small">Modül</label><select id="simModule" class="form-select form-select-sm"><option value="egitim">Eğitim</option><option value="demirbas">Demirbaş</option><option value="finans">Finans</option><option value="proje">Proje</option></select></div>
                <div class="col-md-3"><label class="form-label small">Test Tutarı (TL)</label><input type="number" id="simTutar" value="75000" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small">Örnek Rol</label><select id="simRole" class="form-select form-select-sm">@foreach($roles as $r)<option value="{{ $r->slug }}">{{ $r->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label small">Simülasyon Kararı</label><select id="simDecision" class="form-select form-select-sm"><option value="onayla">Onayla</option><option value="reddet">Reddet</option><option value="revizyon">Revizyon</option></select></div>
            </div>
            <div id="wfSimResult" class="small text-muted">Parametreleri seçip “Simülasyonu Çalıştır” butonuna basın. Gerçek veritabanı ve bildirimler etkilenmez.</div>
        </div>
        <div class="modal-footer"><button type="button" id="wfRunSimExecBtn" class="btn btn-primary btn-sm"><i class="bi bi-play-fill"></i>Simülasyonu Çalıştır</button></div>
    </div></div>
</div>

<script>
(function(){
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const saveUrl = @json(route('is_akisi.definitions.graph', $activeDef));
    const testUrl = @json(route('is_akisi.definitions.test', $activeDef));
    const roles = @json($roles);
    const usersList = @json($users);
    const liveInstance = @json($activeInstance ? ['current_node_id' => $activeInstance->current_node_id, 'status' => $activeInstance->status, 'logs' => $activeInstance->step_logs_json ?? []] : null);

    let graph = @json($activeDef->graph_json ?: \App\Models\WorkflowDefinition::sampleGraph($activeDef->module));
    let selectedNodeId = null;
    let connectingFrom = null;
    let zoom = graph.viewport?.zoom || 1;
    let dirty = false;
    const undoStack = [];
    const redoStack = [];

    const stage = document.getElementById('wfStage');
    const nodesLayer = document.getElementById('wfNodesLayer');
    const svg = document.getElementById('wfSvg');
    const mini = document.getElementById('wfMiniMap');
    const inspector = document.getElementById('wfInspectorBody');
    const statusEl = document.getElementById('wfSaveStatus');

    const snapshot = () => { undoStack.push(JSON.stringify(graph)); if (undoStack.length > 30) undoStack.shift(); redoStack.length = 0; dirty = true; };

    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    function render() {
        stage.style.transform = `scale(${zoom})`;
        nodesLayer.replaceChildren();
        const doneIds = new Set((liveInstance?.logs || []).map(l => l.node_id).filter(Boolean));

        graph.nodes.forEach((n) => {
            const el = document.createElement('div');
            let liveCls = '';
            if (liveInstance) {
                if (liveInstance.current_node_id === n.id) liveCls = liveInstance.status === 'reddedildi' ? ' live-error' : ' live-active';
                else if (doneIds.has(n.id)) liveCls = ' live-done';
            }
            const safeCat = ['temel', 'onay', 'kosul', 'modul'].includes(n.category) ? n.category : 'temel';
            el.className = `wf-node cat-${safeCat}${selectedNodeId === n.id ? ' selected' : ''}${liveCls}`;
            el.style.left = `${Number(n.x) || 0}px`;
            el.style.top = `${Number(n.y) || 0}px`;
            el.dataset.nodeId = String(n.id || '');

            const portIn = document.createElement('div');
            portIn.className = 'wf-port wf-port-in';
            portIn.dataset.portIn = String(n.id || '');
            portIn.title = 'Giriş bağlantısı';

            const titleDiv = document.createElement('div');
            titleDiv.className = 'fw-semibold small text-truncate';
            titleDiv.textContent = String(n.label || '');

            const metaDiv = document.createElement('div');
            metaDiv.className = 'text-muted';
            metaDiv.style.fontSize = '.68rem';
            metaDiv.textContent = String(n.type || '') + (n.config?.role_slug ? ' · ' + String(n.config.role_slug) : '');

            const portOut = document.createElement('div');
            portOut.className = 'wf-port wf-port-out';
            portOut.dataset.portOut = String(n.id || '');
            portOut.title = 'Çıkış bağlantısı (tıkla)';

            el.append(portIn, titleDiv, metaDiv, portOut);

            // Drag node
            let startX, startY, origX, origY, moved = false;
            el.addEventListener('mousedown', (e) => {
                if (e.target.classList.contains('wf-port')) return;
                selectNode(n.id);
                startX = e.clientX; startY = e.clientY; origX = n.x; origY = n.y; moved = false;
                const onMove = (ev) => {
                    const dx = (ev.clientX - startX) / zoom;
                    const dy = (ev.clientY - startY) / zoom;
                    if (Math.abs(dx) > 2 || Math.abs(dy) > 2) moved = true;
                    n.x = Math.max(10, Math.round(origX + dx));
                    n.y = Math.max(10, Math.round(origY + dy));
                    el.style.left = `${n.x}px`; el.style.top = `${n.y}px`;
                    renderEdges();
                };
                const onUp = () => {
                    window.removeEventListener('mousemove', onMove);
                    window.removeEventListener('mouseup', onUp);
                    if (moved) { dirty = true; renderMiniMap(); }
                };
                window.addEventListener('mousemove', onMove);
                window.addEventListener('mouseup', onUp);
            });

            portOut.addEventListener('click', (e) => {
                e.stopPropagation();
                connectingFrom = n.id;
                document.getElementById('wfHintText').textContent = `"${String(n.label || '')}" düğümünden hedef düğümün üst noktasına tıklayın…`;
            });
            portIn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (connectingFrom && connectingFrom !== n.id) {
                    snapshot();
                    const lbl = prompt('Bağlantı etiketi (isteğe bağlı, ör: Onaylandı, Eğitim, tutar > 50000):', '') || '';
                    graph.edges.push({ id: 'e_' + Date.now(), from: connectingFrom, to: n.id, label: lbl });
                    connectingFrom = null;
                    document.getElementById('wfHintText').textContent = 'Bağlantı oluşturuldu.';
                    renderEdges(); renderMiniMap();
                }
            });

            nodesLayer.appendChild(el);
        });

        renderEdges();
        renderMiniMap();
    }

    function renderEdges() {
        svg.querySelectorAll('.wf-edge-g').forEach(e => e.remove());
        const map = Object.fromEntries(graph.nodes.map(n => [n.id, n]));
        graph.edges.forEach((ed) => {
            const a = map[ed.from], b = map[ed.to];
            if (!a || !b) return;
            const x1 = (Number(a.x) || 0) + 90, y1 = (Number(a.y) || 0) + 52, x2 = (Number(b.x) || 0) + 90, y2 = (Number(b.y) || 0);
            const midY = (y1 + y2) / 2;
            const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            g.setAttribute('class', 'wf-edge-g');
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', `M ${x1} ${y1} C ${x1} ${midY}, ${x2} ${midY}, ${x2} ${y2}`);
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', '#64748B');
            path.setAttribute('stroke-width', '1.8');
            path.setAttribute('marker-end', 'url(#wfArrow)');
            g.appendChild(path);
            if (ed.label) {
                const txt = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                txt.setAttribute('x', String((x1 + x2) / 2));
                txt.setAttribute('y', String(midY - 4));
                txt.setAttribute('text-anchor', 'middle');
                txt.setAttribute('fill', '#2563EB');
                txt.setAttribute('font-size', '11');
                txt.setAttribute('font-weight', '600');
                txt.textContent = String(ed.label);
                g.appendChild(txt);
            }
            svg.appendChild(g);
        });
    }

    function renderMiniMap() {
        const rects = graph.nodes.map((n) => {
            const r = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            r.setAttribute('x', String(Number(n.x) || 0));
            r.setAttribute('y', String(Number(n.y) || 0));
            r.setAttribute('width', '160');
            r.setAttribute('height', '46');
            r.setAttribute('rx', '8');
            r.setAttribute('fill', n.id === selectedNodeId ? '#2563EB' : '#94A3B8');
            r.setAttribute('opacity', '0.75');
            return r;
        });
        mini.replaceChildren(...rects);
    }

    function mkLabel(text) {
        const l = document.createElement('label');
        l.className = 'form-label small mb-1';
        l.textContent = text;
        return l;
    }

    function selectNode(id) {
        selectedNodeId = id;
        const n = graph.nodes.find(x => x.id === id);
        document.querySelectorAll('.wf-node').forEach(el => el.classList.toggle('selected', el.dataset.nodeId === id));
        if (!n) return;
        const isLocked = n.type === 'start' || n.type === 'end';

        inspector.replaceChildren();

        const head = document.createElement('div');
        head.className = 'fw-semibold mb-2 d-flex align-items-center gap-1 flex-wrap';
        const headText = document.createElement('span');
        headText.textContent = String(n.label || '');
        const badge = document.createElement('span');
        badge.className = 'badge bg-secondary';
        badge.textContent = String(n.category || 'temel');
        head.append(headText, badge);

        const insLabel = document.createElement('input');
        insLabel.type = 'text'; insLabel.id = 'insLabel'; insLabel.className = 'form-control form-control-sm mb-2';
        insLabel.value = String(n.label || '');

        const insRole = document.createElement('select');
        insRole.id = 'insRole'; insRole.className = 'form-select form-select-sm mb-2';
        const emptyRole = document.createElement('option'); emptyRole.value = ''; emptyRole.textContent = 'Seçiniz';
        insRole.appendChild(emptyRole);
        roles.forEach((r) => {
            const opt = document.createElement('option');
            opt.value = String(r.slug || '');
            opt.textContent = String(r.name || '');
            if ((n.config?.role_slug || '') === r.slug) opt.selected = true;
            insRole.appendChild(opt);
        });

        const insAssignee = document.createElement('select');
        insAssignee.id = 'insAssignee'; insAssignee.className = 'form-select form-select-sm mb-2';
        const emptyUser = document.createElement('option'); emptyUser.value = ''; emptyUser.textContent = 'Rol bazlı (belirli kişi yok)';
        insAssignee.appendChild(emptyUser);
        usersList.forEach((u) => {
            const opt = document.createElement('option');
            opt.value = String(u.id);
            opt.textContent = String(u.name || '');
            if (String(n.config?.assignee_id || '') === String(u.id)) opt.selected = true;
            insAssignee.appendChild(opt);
        });

        const insMod = document.createElement('input');
        insMod.type = 'text'; insMod.id = 'insMod'; insMod.className = 'form-control form-control-sm mb-2';
        insMod.placeholder = 'egitim, finans, proje…';
        insMod.value = String(n.config?.module || '');

        const insDue = document.createElement('input');
        insDue.type = 'number'; insDue.id = 'insDue'; insDue.min = '1'; insDue.className = 'form-control form-control-sm mb-2';
        insDue.value = String(n.config?.due_days || 2);

        const insCond = document.createElement('input');
        insCond.type = 'text'; insCond.id = 'insCond'; insCond.className = 'form-control form-control-sm mb-2';
        insCond.placeholder = 'Örn: tutar > 50000 AND module == "finans"';
        insCond.value = String(n.config?.condition || '');

        const btnRow = document.createElement('div');
        btnRow.className = 'd-flex gap-1 mt-2';

        const applyBtn = document.createElement('button');
        applyBtn.type = 'button'; applyBtn.id = 'insApply'; applyBtn.className = 'btn btn-sm btn-primary flex-grow-1';
        applyBtn.textContent = 'Uygula';

        const dupBtn = document.createElement('button');
        dupBtn.type = 'button'; dupBtn.id = 'insDup'; dupBtn.className = 'btn btn-sm btn-light'; dupBtn.title = 'Çoğalt';
        const dupIcon = document.createElement('i'); dupIcon.className = 'bi bi-copy'; dupBtn.appendChild(dupIcon);

        btnRow.append(applyBtn, dupBtn);

        if (!isLocked) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button'; delBtn.id = 'insDel'; delBtn.className = 'btn btn-sm btn-outline-danger'; delBtn.title = 'Sil';
            const delIcon = document.createElement('i'); delIcon.className = 'bi bi-trash'; delBtn.appendChild(delIcon);
            delBtn.onclick = () => {
                snapshot();
                graph.nodes = graph.nodes.filter(x => x.id !== n.id);
                graph.edges = graph.edges.filter(e => e.from !== n.id && e.to !== n.id);
                selectedNodeId = null; render();
            };
            btnRow.appendChild(delBtn);
        }

        inspector.append(
            head,
            mkLabel('Düğüm Adı'), insLabel,
            mkLabel('Sorumlu Rol'), insRole,
            mkLabel('Atanan Kullanıcı (İsteğe Bağlı)'), insAssignee,
            mkLabel('İlgili Modül'), insMod,
            mkLabel('Onay Süresi (Gün)'), insDue,
            mkLabel('Koşul İfadesi (Koşul Düğümü)'), insCond,
            btnRow
        );

        applyBtn.onclick = () => {
            snapshot();
            n.label = insLabel.value || n.label;
            n.config = Object.assign(n.config || {}, {
                role_slug: insRole.value,
                assignee_id: insAssignee.value ? parseInt(insAssignee.value, 10) : null,
                module: insMod.value,
                due_days: parseInt(insDue.value || '2', 10),
                condition: insCond.value,
            });
            render();
        };
        dupBtn.onclick = () => {
            snapshot();
            const copy = JSON.parse(JSON.stringify(n));
            copy.id = 'n_' + Date.now(); copy.x += 40; copy.y += 40; copy.label += ' (Kopya)';
            if (copy.type === 'start' || copy.type === 'end') copy.type = 'action';
            graph.nodes.push(copy); selectNode(copy.id); render();
        };
    }

    // Add node from palette (click or drag-drop)
    function addNode(type, cat, label, x = 220, y = 180) {
        snapshot();
        const id = 'n_' + Date.now() + '_' + Math.floor(Math.random()*99);
        graph.nodes.push({ id, type, category: cat, label, x, y, config: { due_days: 2 } });
        selectNode(id); render();
    }
    document.querySelectorAll('.wf-palette-item').forEach((item) => {
        item.addEventListener('click', () => addNode(item.dataset.addType, item.dataset.addCat, item.dataset.addLabel, 120 + (graph.nodes.length % 4)*180, 140 + Math.floor(graph.nodes.length/4)*110));
        item.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', JSON.stringify({ type: item.dataset.addType, cat: item.dataset.addCat, label: item.dataset.addLabel }));
        });
    });
    const wrap = document.getElementById('wfCanvasWrap');
    wrap.addEventListener('dragover', (e) => e.preventDefault());
    wrap.addEventListener('drop', (e) => {
        e.preventDefault();
        try {
            const d = JSON.parse(e.dataTransfer.getData('text/plain'));
            const rect = wrap.getBoundingClientRect();
            addNode(d.type, d.cat, d.label, Math.round((e.clientX - rect.left) / zoom), Math.round((e.clientY - rect.top) / zoom));
        } catch {}
    });

    // Save to real backend
    async function persist(status) {
        statusEl.textContent = 'Kaydediliyor…';
        const res = await fetch(saveUrl, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({
                name: document.getElementById('wfDefName')?.value || @json($activeDef->name),
                module: document.getElementById('wfDefModule')?.value || @json($activeDef->module),
                description: document.getElementById('wfDefDesc')?.value || '',
                status,
                graph: { nodes: graph.nodes, edges: graph.edges, viewport: { zoom } },
            }),
        });
        const data = await res.json();
        document.querySelectorAll('.wf-node.live-error').forEach(el => el.classList.remove('live-error'));
        if (res.ok && data.ok) {
            dirty = false;
            statusEl.textContent = `Kaydedildi: v${data.version} · ${data.status.toUpperCase()} (${data.saved_at})`;
        } else {
            (data.problem_nodes || []).forEach((pid) => {
                const el = document.querySelector(`.wf-node[data-node-id="${CSS.escape(String(pid))}"]`);
                if (el) el.classList.add('live-error');
            });
            alert((data.errors && data.errors.length ? data.errors.join('\n') : data.message) || 'Kaydetme hatası');
        }
    }

    document.getElementById('wfSaveBtn')?.addEventListener('click', () => persist(@json($activeDef->status ?: 'yayinda')));
    document.getElementById('wfDraftBtn')?.addEventListener('click', () => persist('taslak'));
    document.getElementById('wfPublishBtn')?.addEventListener('click', () => persist('yayinda'));
    document.getElementById('wfUndoBtn')?.addEventListener('click', () => { if (!undoStack.length) return; redoStack.push(JSON.stringify(graph)); graph = JSON.parse(undoStack.pop()); render(); });
    document.getElementById('wfRedoBtn')?.addEventListener('click', () => { if (!redoStack.length) return; undoStack.push(JSON.stringify(graph)); graph = JSON.parse(redoStack.pop()); render(); });
    document.getElementById('wfZoomIn')?.addEventListener('click', () => { zoom = Math.min(1.5, +(zoom + 0.1).toFixed(2)); render(); });
    document.getElementById('wfZoomOut')?.addEventListener('click', () => { zoom = Math.max(0.5, +(zoom - 0.1).toFixed(2)); render(); });
    document.getElementById('wfFitBtn')?.addEventListener('click', () => { zoom = 0.85; render(); });
    document.getElementById('wfAutoLayoutBtn')?.addEventListener('click', () => {
        snapshot();
        graph.nodes.forEach((n, i) => { n.x = 60 + (i % 4) * 210; n.y = 30 + Math.floor(i / 4) * 120; });
        render();
    });
    document.getElementById('wfTestRunBtn')?.addEventListener('click', () => {
        new bootstrap.Modal(document.getElementById('wfTestModal')).show();
    });
    document.getElementById('wfRunSimExecBtn')?.addEventListener('click', async () => {
        const out = document.getElementById('wfSimResult');
        out.replaceChildren();
        const res = await fetch(testUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({
                module: document.getElementById('simModule').value,
                tutar: document.getElementById('simTutar').value || 0,
                role: document.getElementById('simRole').value,
                decision: document.getElementById('simDecision').value,
                graph: { nodes: graph.nodes, edges: graph.edges },
            }),
        });
        const d = await res.json();
        const summary = document.createElement('div');
        summary.className = 'alert ' + (d.ok ? 'alert-success' : 'alert-warning') + ' py-2 small mb-2';
        summary.textContent = `İzole Simülasyon Sonucu: ${d.terminal_status || 'tamam'} · ${d.steps_count || 0} düğüm (DB değişikliği yapılmadı)`;
        out.appendChild(summary);

        if (d.validation && d.validation.errors && d.validation.errors.length) {
            const errBox = document.createElement('div');
            errBox.className = 'alert alert-danger py-2 small mb-2';
            errBox.textContent = d.validation.errors.join(' | ');
            out.appendChild(errBox);
        }

        const ul = document.createElement('ol');
        ul.className = 'small mb-2 ps-3';
        (d.path || []).forEach((p) => {
            const li = document.createElement('li');
            li.textContent = `${p.label} [${p.type}]`;
            ul.appendChild(li);
        });
        out.appendChild(ul);

        if (d.edges_taken && d.edges_taken.length) {
            const h = document.createElement('div'); h.className = 'fw-semibold small mb-1'; h.textContent = 'Seçilen Bağlantılar & Koşul Nedenleri:';
            const el = document.createElement('ul'); el.className = 'small mb-0 ps-3 text-muted';
            d.edges_taken.forEach((ed) => {
                const li = document.createElement('li');
                li.textContent = `${ed.from} → ${ed.to}` + (ed.label ? ` (${ed.label})` : '') + ` — ${ed.reason || ''}`;
                el.appendChild(li);
            });
            out.append(h, el);
        }
    });

    render();
    if (graph.nodes[2]) selectNode(graph.nodes[2].id);
})();
</script>
@endif
@endsection
