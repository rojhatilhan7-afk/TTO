<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Services\Enterprise\WorkflowGraphEngine;
use App\Services\Notifications\CentralNotificationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkflowController extends Controller
{
    public function index(Request $request)
    {
        WorkflowDefinition::ensureDefaults();

        $defFilter = $request->query('durum', 'all');
        $definitions = WorkflowDefinition::withCount('instances')
            ->when($defFilter === 'yayinda', fn ($q) => $q->where('status', 'yayinda'))
            ->when($defFilter === 'taslak', fn ($q) => $q->where('status', 'taslak'))
            ->orderBy('id')->get();

        $activeDef = $request->filled('akis')
            ? WorkflowDefinition::find($request->integer('akis'))
            : $definitions->first();

        $instFilter = $request->query('surec_durum', 'all');
        $instances = WorkflowInstance::with(['definition', 'starter'])
            ->when($instFilter === 'devam', fn ($q) => $q->where('status', 'devam_ediyor'))
            ->when($instFilter === 'onaylandi', fn ($q) => $q->where('status', 'onaylandi'))
            ->when($instFilter === 'reddedildi', fn ($q) => $q->where('status', 'reddedildi'))
            ->when($instFilter === 'geciken', fn ($q) => $q->where('status', 'devam_ediyor')->whereNotNull('due_at')->where('due_at', '<', now()))
            ->latest('id')->paginate(15)->withQueryString();

        $activeInstance = $request->filled('surec')
            ? WorkflowInstance::with('definition')->find($request->integer('surec'))
            : null;
        if ($activeInstance && $activeInstance->definition) {
            $activeDef = $activeInstance->definition;
        }

        $roles = Role::orderBy('name')->get(['slug', 'name']);
        $users = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $counts = [
            'all_defs' => WorkflowDefinition::count(),
            'published' => WorkflowDefinition::where('status', 'yayinda')->count(),
            'drafts' => WorkflowDefinition::where('status', 'taslak')->count(),
            'running' => WorkflowInstance::where('status', 'devam_ediyor')->count(),
            'approved' => WorkflowInstance::where('status', 'onaylandi')->count(),
            'rejected' => WorkflowInstance::where('status', 'reddedildi')->count(),
            'overdue' => WorkflowInstance::where('status', 'devam_ediyor')->whereNotNull('due_at')->where('due_at', '<', now())->count(),
        ];

        return view('is_akisi.index', compact(
            'definitions', 'activeDef', 'instances', 'activeInstance',
            'roles', 'users', 'counts', 'defFilter', 'instFilter'
        ));
    }

    public function storeDefinition(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'module' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'step1_title' => ['nullable', 'string', 'max:120'],
            'step2_title' => ['nullable', 'string', 'max:120'],
        ]);

        $steps = [['order' => 1, 'title' => $data['step1_title'] ?: 'Yönetici Onayı', 'role_slug' => 'yonetici', 'due_days' => 2]];
        if (! empty($data['step2_title'])) {
            $steps[] = ['order' => 2, 'title' => $data['step2_title'], 'role_slug' => 'super-admin', 'due_days' => 3];
        }

        $def = WorkflowDefinition::create([
            'code' => 'WF-'.strtoupper(Str::random(5)),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'module' => $data['module'],
            'version' => 1,
            'status' => 'taslak',
            'steps_json' => $steps,
            'graph_json' => WorkflowDefinition::sampleGraph($data['module']),
            'is_active' => false,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('is_akisi.index', ['akis' => $def->id])->with('success', 'Yeni iş akışı taslağı oluşturuldu.');
    }

    /** Görsel editörden gelen düğüm + bağlantı grafiğini doğrular, kaydeder ve tam snapshot ile sürümlendirir. */
    public function saveGraph(Request $request, WorkflowDefinition $tanim, WorkflowGraphEngine $engine): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:500'],
            'module' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:taslak,yayinda,arsiv'],
            'graph' => ['required', 'array'],
            'graph.nodes' => ['required', 'array', 'min:2'],
            'graph.edges' => ['nullable', 'array'],
        ]);

        $isPublishing = $data['status'] === 'yayinda';
        $validation = $engine->validateGraph($data['graph'], $isPublishing);
        if (! $validation['valid']) {
            return response()->json([
                'ok' => false,
                'message' => $validation['errors'][0] ?? 'Geçersiz iş akışı grafiği.',
                'errors' => $validation['errors'],
                'problem_nodes' => $validation['problem_nodes'],
                'problem_edges' => $validation['problem_edges'],
            ], 422);
        }

        $nodes = $data['graph']['nodes'];
        $derivedSteps = collect($nodes)
            ->filter(fn ($n) => $engine->isHumanApprovalNode($n))
            ->values()
            ->map(fn ($n, $i) => [
                'order' => $i + 1,
                'node_id' => $n['id'],
                'title' => $n['label'] ?? 'Adım '.($i + 1),
                'role_slug' => $n['config']['role_slug'] ?? 'yonetici',
                'assignee_id' => $n['config']['assignee_id'] ?? null,
                'due_days' => (int) ($n['config']['due_days'] ?? 2),
            ])->all();

        $nextVersion = $isPublishing ? $tanim->version + 1 : $tanim->version;
        $versions = $tanim->versions_json ?? [];

        if ($isPublishing) {
            // Değiştirilemez tam grafik snapshot kaydı
            $versions[] = [
                'version' => $nextVersion,
                'saved_at' => now()->format('d.m.Y H:i'),
                'saved_by' => $request->user()->name,
                'node_count' => count($nodes),
                'edge_count' => count($data['graph']['edges'] ?? []),
                'status' => 'yayinda',
                'graph_json' => $data['graph'],
            ];
            $versions = array_slice($versions, -20);
        }

        $tanim->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? $tanim->description,
            'module' => $data['module'],
            'status' => $data['status'],
            'is_active' => $isPublishing,
            'published_at' => $isPublishing ? now() : $tanim->published_at,
            'version' => $nextVersion,
            'graph_json' => $data['graph'],
            'steps_json' => ! empty($derivedSteps) ? $derivedSteps : ($tanim->steps_json ?? []),
            'versions_json' => $versions,
        ]);

        AuditLog::record('is_akisi', 'update', "İş akışı grafiği kaydedildi: {$tanim->name} (v{$tanim->version} · {$tanim->status})", $tanim);

        return response()->json([
            'ok' => true,
            'id' => $tanim->id,
            'version' => $tanim->version,
            'status' => $tanim->status,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /** Eski bir yayınlanmış sürüm snapshot'ını yeni bir taslak olarak geri yükler (eski sürüm geçmişini bozmaz). */
    public function restoreVersion(Request $request, WorkflowDefinition $tanim): RedirectResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $target = collect($tanim->versions_json ?? [])->firstWhere('version', (int) $data['version']);
        abort_unless($target && ! empty($target['graph_json']), 404, 'İstenen sürüme ait tam grafik snapshot bulunamadı.');

        $draft = WorkflowDefinition::create([
            'code' => 'WF-'.strtoupper(Str::random(5)),
            'name' => $tanim->name." (v{$target['version']} Geri Yükleme Taslağı)",
            'description' => $tanim->description,
            'module' => $tanim->module,
            'version' => 1,
            'status' => 'taslak',
            'steps_json' => $tanim->steps_json,
            'graph_json' => $target['graph_json'],
            'versions_json' => [],
            'is_active' => false,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('is_akisi', 'create', "İş akışı v{$target['version']} sürümü yeni taslak olarak geri yüklendi: {$draft->name}", $draft);

        return redirect()->route('is_akisi.index', ['akis' => $draft->id])
            ->with('success', "v{$target['version']} sürümü yeni taslak olarak geri yüklendi.");
    }

    /** Farklı Kaydet: mevcut akışı yeni taslak olarak kopyalar. */
    public function cloneDefinition(Request $request, WorkflowDefinition $tanim): RedirectResponse
    {
        $copy = WorkflowDefinition::create([
            'code' => 'WF-'.strtoupper(Str::random(5)),
            'name' => $tanim->name.' (Kopya)',
            'description' => $tanim->description,
            'module' => $tanim->module,
            'version' => 1,
            'status' => 'taslak',
            'steps_json' => $tanim->steps_json,
            'graph_json' => $tanim->graph_json,
            'is_active' => false,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('is_akisi.index', ['akis' => $copy->id])->with('success', 'İş akışı kopyalandı.');
    }

    /** İzole simülasyon: gerçek DB veya bildirim değişikliği yapmadan koşul + grafik yolunu test eder. */
    public function testRun(Request $request, WorkflowDefinition $tanim, WorkflowGraphEngine $engine): JsonResponse
    {
        $data = $request->validate([
            'module' => ['nullable', 'string', 'max:50'],
            'tutar' => ['nullable', 'numeric'],
            'role' => ['nullable', 'string', 'max:50'],
            'doc_type' => ['nullable', 'string', 'max:60'],
            'decision' => ['nullable', 'in:onayla,reddet,revizyon'],
            'graph' => ['nullable', 'array'],
        ]);

        $graph = ! empty($data['graph']['nodes']) ? $data['graph'] : ($tanim->graph_json ?: WorkflowDefinition::sampleGraph($tanim->module));
        $context = [
            'module' => $data['module'] ?? $tanim->module ?: 'egitim',
            'tutar' => isset($data['tutar']) ? (float) $data['tutar'] : 0,
            'role' => $data['role'] ?? ($request->user()->role?->slug ?? 'personel'),
            'doc_type' => $data['doc_type'] ?? ($data['module'] ?? $tanim->module ?: 'egitim'),
        ];

        $sim = $engine->simulate($graph, $context, $data['decision'] ?? 'onayla');

        return response()->json($sim);
    }

    public function startInstance(Request $request, WorkflowGraphEngine $engine, CentralNotificationEngine $notifications): RedirectResponse
    {
        $data = $request->validate([
            'workflow_definition_id' => ['required', 'exists:workflow_definitions,id'],
            'subject_label' => ['required', 'string', 'max:200'],
            'subject_id' => ['nullable', 'integer'],
            'context_module' => ['nullable', 'string', 'max:40'],
            'tutar' => ['nullable', 'numeric', 'min:0'],
            'doc_type' => ['nullable', 'string', 'max:60'],
        ]);

        $def = WorkflowDefinition::findOrFail($data['workflow_definition_id']);
        $graph = $def->graph_json ?: WorkflowDefinition::sampleGraph($def->module);
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');
        $startNode = $nodes->firstWhere('type', 'start');
        abort_unless($startNode, 422, 'İş akışı geçerli bir başlangıç düğümüne sahip değil.');

        $context = [
            'module' => $data['context_module'] ?? $def->module,
            'tutar' => isset($data['tutar']) ? (float) $data['tutar'] : 0,
            'doc_type' => $data['doc_type'] ?? ($data['context_module'] ?? $def->module),
            'role' => $request->user()->role?->slug ?? 'personel',
            // Çalışan süreç, başladığı sürümün grafik snapshot'ı ile devam eder
            'graph_snapshot' => $graph,
        ];

        $advance = $engine->advanceFrom($graph, $startNode['id'], $context, null);
        $nextNode = $advance['next_node'];
        $terminal = $advance['terminal_status'];
        $dueDays = max(1, (int) ($nextNode['config']['due_days'] ?? 3));

        $inst = DB::transaction(function () use ($def, $data, $startNode, $nextNode, $terminal, $dueDays, $context, $advance, $request) {
            $created = WorkflowInstance::create([
                'workflow_definition_id' => $def->id,
                'definition_version' => $def->version,
                'subject_type' => $data['context_module'] ?? $def->module,
                'subject_id' => (int) ($data['subject_id'] ?? 0),
                'subject_label' => $data['subject_label'],
                'current_step' => 1,
                'current_node_id' => $nextNode['id'] ?? $startNode['id'],
                'status' => $terminal ?? 'devam_ediyor',
                'due_at' => $terminal ? null : now()->addDays($dueDays),
                'completed_at' => $terminal ? now() : null,
                'context_json' => $context,
                'step_logs_json' => [[
                    'step' => 0,
                    'node_id' => $startNode['id'],
                    'action' => 'baslatildi',
                    'edges' => $advance['edges_taken'],
                    'by' => $request->user()->name,
                    'at' => now()->format('d.m.Y H:i'),
                ]],
                'started_by' => $request->user()->id,
            ]);

            AuditLog::record('is_akisi', 'create', "İş akışı başlatıldı: {$def->name} ({$created->subject_label})", $created);

            return $created;
        });

        $notifications->notifyWorkflowEvent($inst, 'started', $request->user(), $nextNode);
        if (! $terminal && $nextNode) {
            $notifications->notifyWorkflowEvent($inst, 'step_assigned', $request->user(), $nextNode);
        }

        return redirect()->route('is_akisi.index', ['surec' => $inst->id])->with('success', 'İş akışı süreci başlatıldı.');
    }

    public function decide(Request $request, WorkflowInstance $surec, WorkflowGraphEngine $engine, CentralNotificationEngine $notifications): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:onayla,reddet,revizyon'],
            'note' => ['nullable', 'string', 'max:400'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        $outcome = DB::transaction(function () use ($surec, $data, $request, $engine) {
            $locked = WorkflowInstance::with('definition')->where('id', $surec->id)->lockForUpdate()->firstOrFail();

            // Idempotency: aynı istek anahtarı daha önce işlendiyse ikinci kez uygulama
            $logs = $locked->step_logs_json ?? [];
            if (! empty($data['idempotency_key'])) {
                foreach ($logs as $entry) {
                    if (($entry['idempotency_key'] ?? null) === $data['idempotency_key']) {
                        return ['idempotent' => true, 'instance' => $locked, 'next_node' => null, 'event' => null];
                    }
                }
            }

            abort_unless($locked->status === 'devam_ediyor', 422, 'Bu süreç zaten sonuçlanmış veya bu adım işlenmiş.');

            $context = $locked->context_json ?? [];
            $graph = $context['graph_snapshot'] ?? ($locked->definition?->graph_json ?: WorkflowDefinition::sampleGraph($locked->subject_type ?: 'genel'));
            $nodes = collect($graph['nodes'] ?? [])->keyBy('id');
            $currentNode = $nodes->get($locked->current_node_id) ?? ['id' => $locked->current_node_id, 'label' => 'Onay Adımı', 'config' => []];

            // 4-göz + Düğüm Rolü + Atanan Kullanıcı kontrolü
            $authCheck = $engine->canUserActOnNode($request->user(), $currentNode, (int) $locked->started_by);
            abort_unless($authCheck['allowed'], 403, $authCheck['reason']);

            $advance = $engine->advanceFrom($graph, (string) $locked->current_node_id, $context, $data['decision']);
            $nextNode = $advance['next_node'];
            $terminal = $advance['terminal_status'];

            $logs[] = [
                'step' => $locked->current_step,
                'node_id' => $locked->current_node_id,
                'node_label' => $currentNode['label'] ?? $locked->current_node_id,
                'action' => $data['decision'],
                'note' => $data['note'] ?? null,
                'edges' => $advance['edges_taken'],
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'by' => $request->user()->name,
                'by_id' => $request->user()->id,
                'at' => now()->format('d.m.Y H:i'),
            ];

            if ($terminal === 'reddedildi' || $data['decision'] === 'reddet') {
                $locked->update([
                    'status' => 'reddedildi',
                    'current_node_id' => $nextNode['id'] ?? $locked->current_node_id,
                    'completed_at' => now(),
                    'step_logs_json' => $logs,
                ]);
                $event = 'rejected';
            } elseif ($terminal === 'revizyon_bekliyor' || $data['decision'] === 'revizyon') {
                $locked->update([
                    'current_node_id' => $nextNode['id'] ?? $locked->current_node_id,
                    'step_logs_json' => $logs,
                ]);
                $event = 'revision';
            } elseif ($terminal === 'onaylandi') {
                $locked->update([
                    'status' => 'onaylandi',
                    'current_node_id' => $nextNode['id'] ?? 'n_end',
                    'completed_at' => now(),
                    'step_logs_json' => $logs,
                ]);
                $event = 'completed';
            } else {
                $dueDays = max(1, (int) ($nextNode['config']['due_days'] ?? 3));
                $locked->update([
                    'current_step' => $locked->current_step + 1,
                    'current_node_id' => $nextNode['id'] ?? $locked->current_node_id,
                    'due_at' => now()->addDays($dueDays),
                    'step_logs_json' => $logs,
                ]);
                $event = 'approved';
            }

            AuditLog::record(
                'is_akisi',
                $data['decision'] === 'onayla' ? 'approve' : 'reject',
                "İş akışı adımı ({$locked->subject_label} · ".($currentNode['label'] ?? $locked->current_node_id)."): {$data['decision']}",
                $locked
            );

            return ['idempotent' => false, 'instance' => $locked->fresh(), 'next_node' => $nextNode, 'event' => $event];
        });

        if (! $outcome['idempotent'] && $outcome['event']) {
            $notifications->notifyWorkflowEvent($outcome['instance'], $outcome['event'], $request->user(), $outcome['next_node']);
            if ($outcome['event'] === 'approved' && $outcome['next_node']) {
                $notifications->notifyWorkflowEvent($outcome['instance'], 'step_assigned', $request->user(), $outcome['next_node']);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'idempotent' => $outcome['idempotent'],
                'status' => $outcome['instance']->status,
                'current_node_id' => $outcome['instance']->current_node_id,
            ]);
        }

        return back()->with('success', $outcome['idempotent'] ? 'Bu onay işlemi daha önce kaydedilmiş.' : 'İş akışı kararı kaydedildi.');
    }
}
