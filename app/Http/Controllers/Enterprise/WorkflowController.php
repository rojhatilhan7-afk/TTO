<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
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

    /** Görsel editörden gelen düğüm + bağlantı grafiğini gerçek veritabanına kaydeder ve sürümlendirir. */
    public function saveGraph(Request $request, WorkflowDefinition $tanim): JsonResponse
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

        $nodes = $data['graph']['nodes'];
        $hasStart = collect($nodes)->contains(fn ($n) => ($n['type'] ?? '') === 'start');
        $hasEnd = collect($nodes)->contains(fn ($n) => ($n['type'] ?? '') === 'end');
        if (! $hasStart || ! $hasEnd) {
            return response()->json(['ok' => false, 'message' => 'İş akışı en az bir Başlangıç ve bir Bitiş düğümü içermelidir.'], 422);
        }

        $derivedSteps = collect($nodes)
            ->filter(fn ($n) => in_array($n['category'] ?? '', ['onay', 'modul'], true))
            ->values()
            ->map(fn ($n, $i) => [
                'order' => $i + 1,
                'node_id' => $n['id'],
                'title' => $n['label'] ?? 'Adım '.($i + 1),
                'role_slug' => $n['config']['role_slug'] ?? 'yonetici',
                'due_days' => (int) ($n['config']['due_days'] ?? 2),
            ])->all();

        $versions = $tanim->versions_json ?? [];
        $versions[] = [
            'version' => $tanim->version,
            'saved_at' => now()->format('d.m.Y H:i'),
            'saved_by' => $request->user()->name,
            'node_count' => count($nodes),
            'status' => $data['status'],
        ];
        $versions = array_slice($versions, -15);

        $nextVersion = $data['status'] === 'yayinda' ? $tanim->version + 1 : $tanim->version;

        $tanim->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? $tanim->description,
            'module' => $data['module'],
            'status' => $data['status'],
            'is_active' => $data['status'] === 'yayinda',
            'published_at' => $data['status'] === 'yayinda' ? now() : $tanim->published_at,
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

    /** Koşul düğümlerini gerçek örnek veriyle test eder ve izlenen düğüm yolunu döner. */
    public function testRun(Request $request, WorkflowDefinition $tanim): JsonResponse
    {
        $moduleInput = mb_strtolower((string) $request->input('module', $tanim->module ?: 'egitim'));
        $graph = $tanim->graph_json ?: WorkflowDefinition::sampleGraph($tanim->module);
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');
        $edges = collect($graph['edges'] ?? []);

        $start = $nodes->firstWhere('type', 'start');
        $path = [];
        $visited = [];
        $curr = $start['id'] ?? null;

        while ($curr && ! isset($visited[$curr]) && count($path) < 25) {
            $visited[$curr] = true;
            $node = $nodes->get($curr);
            if (! $node) {
                break;
            }
            $path[] = ['id' => $node['id'], 'label' => $node['label'], 'type' => $node['type']];
            if ($node['type'] === 'end') {
                break;
            }
            $outgoing = $edges->where('from', $curr)->values();
            if ($outgoing->isEmpty()) {
                break;
            }
            // Koşul veya onay düğümünde uygun dalı seç
            $chosen = $outgoing->first(function ($e) use ($moduleInput) {
                $lbl = mb_strtolower((string) ($e['label'] ?? ''));

                return $lbl !== '' && (str_contains($lbl, $moduleInput) || str_contains($lbl, 'onay'));
            }) ?? $outgoing->first();
            $curr = $chosen['to'] ?? null;
        }

        return response()->json(['ok' => true, 'path' => $path, 'steps_count' => count($path)]);
    }

    public function startInstance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'workflow_definition_id' => ['required', 'exists:workflow_definitions,id'],
            'subject_label' => ['required', 'string', 'max:200'],
            'subject_id' => ['nullable', 'integer'],
            'context_module' => ['nullable', 'string', 'max:40'],
        ]);

        $def = WorkflowDefinition::findOrFail($data['workflow_definition_id']);
        $graph = $def->graph_json ?: WorkflowDefinition::sampleGraph($def->module);
        $firstApprovalNode = collect($graph['nodes'] ?? [])->first(fn ($n) => ($n['category'] ?? '') === 'onay' || ($n['category'] ?? '') === 'modul');

        $inst = WorkflowInstance::create([
            'workflow_definition_id' => $def->id,
            'definition_version' => $def->version,
            'subject_type' => $data['context_module'] ?? $def->module,
            'subject_id' => (int) ($data['subject_id'] ?? 0),
            'subject_label' => $data['subject_label'],
            'current_step' => 1,
            'current_node_id' => $firstApprovalNode['id'] ?? 'n_approve',
            'status' => 'devam_ediyor',
            'due_at' => now()->addDays(3),
            'context_json' => ['module' => $data['context_module'] ?? $def->module],
            'step_logs_json' => [[
                'step' => 0,
                'node_id' => 'n_start',
                'action' => 'baslatildi',
                'by' => $request->user()->name,
                'at' => now()->format('d.m.Y H:i'),
            ]],
            'started_by' => $request->user()->id,
        ]);

        AuditLog::record('is_akisi', 'create', "İş akışı başlatıldı: {$def->name} ({$inst->subject_label})", $inst);

        return redirect()->route('is_akisi.index', ['surec' => $inst->id])->with('success', 'İş akışı süreci başlatıldı.');
    }

    public function decide(Request $request, WorkflowInstance $surec): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:onayla,reddet,revizyon'],
            'note' => ['nullable', 'string', 'max:400'],
        ]);

        abort_unless($surec->status === 'devam_ediyor', 422, 'Bu süreç zaten sonuçlanmış.');

        // 4-göz ilkesi: kullanıcı kendi başlattığı süreci onaylayamaz (Super Admin hariç)
        abort_if($surec->started_by === $request->user()->id && ! $request->user()->isSuperAdmin(), 403, 'Kendi başlattığınız iş akışı adımını onaylayamazsınız.');

        DB::transaction(function () use ($surec, $data, $request) {
            $locked = WorkflowInstance::where('id', $surec->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'devam_ediyor', 422, 'Bu adım zaten işlenmiş.');

            $steps = $locked->definition->steps_json ?? [];
            $logs = $locked->step_logs_json ?? [];
            $logs[] = [
                'step' => $locked->current_step,
                'node_id' => $locked->current_node_id,
                'action' => $data['decision'],
                'note' => $data['note'] ?? null,
                'by' => $request->user()->name,
                'at' => now()->format('d.m.Y H:i'),
            ];

            if ($data['decision'] === 'reddet') {
                $locked->update([
                    'status' => 'reddedildi',
                    'current_node_id' => 'n_notify_reject',
                    'completed_at' => now(),
                    'step_logs_json' => $logs,
                ]);
            } elseif ($data['decision'] === 'revizyon') {
                $locked->update([
                    'current_node_id' => 'n_revision',
                    'step_logs_json' => $logs,
                ]);
            } elseif ($locked->current_step >= max(1, count($steps))) {
                $locked->update([
                    'status' => 'onaylandi',
                    'current_node_id' => 'n_end',
                    'completed_at' => now(),
                    'step_logs_json' => $logs,
                ]);
            } else {
                $nextStep = $locked->current_step + 1;
                $nextNodeId = $steps[$nextStep - 1]['node_id'] ?? 'n_approve';
                $locked->update([
                    'current_step' => $nextStep,
                    'current_node_id' => $nextNodeId,
                    'step_logs_json' => $logs,
                ]);
            }

            AuditLog::record('is_akisi', $data['decision'] === 'onayla' ? 'approve' : 'reject', "İş akışı adımı ({$locked->subject_label}): {$data['decision']}", $locked);
        });

        return back()->with('success', 'İş akışı kararı kaydedildi.');
    }
}
