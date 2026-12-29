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
                        ['approve_parallel','onay','bi-diagram-2','Paralel Onay'],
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
                    <div class="text-muted py-1 border-bottom" style="border-color: var(--border) !important;">v{{ $ver['version'] }} · {{ $ver['saved_at'] }} ({{ $ver['saved_by'] }})</div>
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
        <form method="POST" action="{{ route('is_akisi.start') }}" class="d-flex gap-1">
            @csrf
            <input type="hidden" name="workflow_definition_id" value="{{ $activeDef->id }}">
            <input type="text" name="subject_label" class="form-control form-control-sm" placeholder="Süreç konusu (ör. Eğitim Bütçe Onayı)" required>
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
<script>
(function(){
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const saveUrl = @json(route('is_akisi.definitions.graph', $activeDef));
    const testUrl = @json(route('is_akisi.definitions.test', $activeDef));
    const roles = @json($roles);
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
        nodesLayer.innerHTML = '';
        const doneIds = new Set((liveInstance?.logs || []).map(l => l.node_id).filter(Boolean));

        graph.nodes.forEach((n) => {
            const el = document.createElement('div');
            let liveCls = '';
            if (liveInstance) {
                if (liveInstance.current_node_id === n.id) liveCls = liveInstance.status === 'reddedildi' ? ' live-error' : ' live-active';
                else if (doneIds.has(n.id)) liveCls = ' live-done';
            }
            el.className = `wf-node cat-${n.category || 'temel'}${selectedNodeId === n.id ? ' selected' : ''}${liveCls}`;
            el.style.left = `${n.x}px`;
            el.style.top = `${n.y}px`;
            el.dataset.nodeId = n.id;
            el.innerHTML = `
                <div class="wf-port wf-port-in" data-port-in="${n.id}" title="Giriş bağlantısı"></div>
                <div class="fw-semibold small text-truncate">${n.label}</div>
                <div class="text-muted" style="font-size:.68rem">${n.type} ${n.config?.role_slug ? '· '+n.config.role_slug : ''}</div>
                <div class="wf-port wf-port-out" data-port-out="${n.id}" title="Çıkış bağlantısı (tıkla)"></div>
            `;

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

            el.querySelector('[data-port-out]').addEventListener('click', (e) => {
                e.stopPropagation();
                connectingFrom = n.id;
                document.getElementById('wfHintText').textContent = `"${n.label}" düğümünden hedef düğümün üst noktasına tıklayın…`;
            });
            el.querySelector('[data-port-in]').addEventListener('click', (e) => {
                e.stopPropagation();
                if (connectingFrom && connectingFrom !== n.id) {
                    snapshot();
                    const lbl = prompt('Bağlantı etiketi (isteğe bağlı, ör: Onaylandı, Eğitim):', '') || '';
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
            const x1 = a.x + 90, y1 = a.y + 52, x2 = b.x + 90, y2 = b.y;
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
                txt.textContent = ed.label;
                g.appendChild(txt);
            }
            svg.appendChild(g);
        });
    }

    function renderMiniMap() {
        mini.innerHTML = graph.nodes.map(n => `<rect x="${n.x}" y="${n.y}" width="160" height="46" rx="8" fill="${n.id === selectedNodeId ? '#2563EB' : '#94A3B8'}" opacity="0.75"/>`).join('');
    }

    function selectNode(id) {
        selectedNodeId = id;
        const n = graph.nodes.find(x => x.id === id);
        document.querySelectorAll('.wf-node').forEach(el => el.classList.toggle('selected', el.dataset.nodeId === id));
        if (!n) return;
        const roleOpts = roles.map(r => `<option value="${r.slug}" ${(n.config?.role_slug||'')===r.slug?'selected':''}>${r.name}</option>`).join('');
        const isLocked = n.type === 'start' || n.type === 'end';
        inspector.innerHTML = `
            <div class="fw-semibold mb-2">${n.label} <span class="badge bg-secondary">${n.category}</span></div>
            <label class="form-label small mb-1">Düğüm Adı</label>
            <input type="text" id="insLabel" value="${n.label}" class="form-control form-control-sm mb-2">
            <label class="form-label small mb-1">Sorumlu Rol</label>
            <select id="insRole" class="form-select form-select-sm mb-2"><option value="">Seçiniz</option>${roleOpts}</select>
            <label class="form-label small mb-1">İlgili Modül</label>
            <input type="text" id="insMod" value="${n.config?.module || ''}" class="form-control form-control-sm mb-2" placeholder="egitim, finans, proje…">
            <label class="form-label small mb-1">Onay Süresi (Gün)</label>
            <input type="number" id="insDue" value="${n.config?.due_days || 2}" min="1" class="form-control form-control-sm mb-2">
            <label class="form-label small mb-1">Koşul İfadesi (Koşul Düğümü)</label>
            <input type="text" id="insCond" value="${n.config?.condition || ''}" class="form-control form-control-sm mb-2" placeholder="Örn: tutar > 50000">
            <div class="d-flex gap-1 mt-2">
                <button type="button" class="btn btn-sm btn-primary flex-grow-1" id="insApply">Uygula</button>
                <button type="button" class="btn btn-sm btn-light" id="insDup" title="Çoğalt"><i class="bi bi-copy"></i></button>
                ${isLocked ? '' : '<button type="button" class="btn btn-sm btn-outline-danger" id="insDel" title="Sil"><i class="bi bi-trash"></i></button>'}
            </div>
        `;
        document.getElementById('insApply').onclick = () => {
            snapshot();
            n.label = document.getElementById('insLabel').value || n.label;
            n.config = Object.assign(n.config || {}, {
                role_slug: document.getElementById('insRole').value,
                module: document.getElementById('insMod').value,
                due_days: parseInt(document.getElementById('insDue').value || '2', 10),
                condition: document.getElementById('insCond').value,
            });
            render();
        };
        document.getElementById('insDup').onclick = () => {
            snapshot();
            const copy = JSON.parse(JSON.stringify(n));
            copy.id = 'n_' + Date.now(); copy.x += 40; copy.y += 40; copy.label += ' (Kopya)';
            if (copy.type === 'start' || copy.type === 'end') copy.type = 'action';
            graph.nodes.push(copy); selectNode(copy.id); render();
        };
        const delBtn = document.getElementById('insDel');
        if (delBtn) delBtn.onclick = () => {
            snapshot();
            graph.nodes = graph.nodes.filter(x => x.id !== n.id);
            graph.edges = graph.edges.filter(e => e.from !== n.id && e.to !== n.id);
            selectedNodeId = null; render();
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
        if (res.ok && data.ok) {
            dirty = false;
            statusEl.textContent = `Kaydedildi: v${data.version} · ${data.status.toUpperCase()} (${data.saved_at})`;
        } else {
            alert(data.message || 'Kaydetme hatası');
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
    document.getElementById('wfTestRunBtn')?.addEventListener('click', async () => {
        const res = await fetch(testUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, body: JSON.stringify({ module: 'egitim' }) });
        const d = await res.json();
        if (d.ok) alert('Test Yürütme Yolu (' + d.steps_count + ' adım):\n' + d.path.map((p,i) => `${i+1}. ${p.label}`).join('\n'));
    });

    render();
    if (graph.nodes[2]) selectNode(graph.nodes[2].id);
})();
</script>
@endif
@endsection
