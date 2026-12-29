<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditCenterController extends Controller
{
    /** Her oturum açmış kullanıcı için hafif heartbeat uç noktası. */
    public function heartbeat(Request $request): JsonResponse
    {
        return response()->json(['ok' => true, 'at' => now()->toIso8601String()]);
    }

    public function index(Request $request)
    {
        // Denetim paneli görüntüleme işlemini de denetle (mükerrer spam engeli: filtre yoksa oturumda 1 kez değil, hafif kayıt)
        if (! $request->filled('page') && ! $request->query('no_log')) {
            AuditLog::record('denetim', 'audit_view', 'Sistem Denetimi ve Kullanıcı Aktiviteleri paneli görüntülendi');
        }

        $today = Carbon::today();
        $recentSessions = UserSession::with(['user.role'])->latest('last_activity_at')->limit(40)->get();

        $onlineUsers = $recentSessions->filter(fn ($s) => $s->live_status === 'online')->unique('user_id')->count();
        $openSessions = $recentSessions->filter(fn ($s) => in_array($s->live_status, ['online', 'bosta'], true))->count();

        $stats = [
            'online_users' => $onlineUsers,
            'today_logins' => AuditLog::where('action', 'login')->whereDate('created_at', $today)->count(),
            'today_actions' => AuditLog::whereDate('created_at', $today)->count(),
            'failed_logins' => AuditLog::where('action', 'login_failed')->whereDate('created_at', $today)->count(),
            'access_denied' => AuditLog::where('action', 'access_denied')->whereDate('created_at', $today)->count(),
            'active_24h' => UserSession::where('last_activity_at', '>=', now()->subHours(24))->distinct('user_id')->count('user_id'),
            'open_sessions' => $openSessions,
        ];

        $logsQuery = $this->filteredLogsQuery($request);
        $logs = $logsQuery->paginate(25)->withQueryString();

        $securityEvents = AuditLog::with('user.role')
            ->where(fn ($q) => $q
                ->whereIn('action', ['login_failed', 'access_denied'])
                ->orWhereIn('result', ['basarisiz', 'reddedildi'])
                ->orWhere('module', 'yetki'))
            ->latest('id')
            ->limit(25)
            ->get();

        $integrity = $request->user()->can('audit.security-events')
            ? AuditLog::verifyIntegrity(200)
            : null;

        return view('denetim.index', [
            'stats' => $stats,
            'sessions' => $recentSessions,
            'logs' => $logs,
            'securityEvents' => $securityEvents,
            'integrity' => $integrity,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'modules' => AuditLog::distinct()->orderBy('module')->pluck('module'),
            'actions' => AuditLog::actionLabels(),
        ]);
    }

    public function userTimeline(User $kullanici)
    {
        $kullanici->load('role');
        $sessions = UserSession::where('user_id', $kullanici->id)->latest('logged_in_at')->limit(30)->get();
        $logs = AuditLog::where('user_id', $kullanici->id)->latest('id')->paginate(30);

        return view('denetim.user', compact('kullanici', 'sessions', 'logs'));
    }

    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $logs = $this->filteredLogsQuery($request)->limit(500)->get();

        $headers = ['Tarih / Saat', 'Kullanıcı', 'Rol', 'Modül', 'İşlem', 'Sonuç', 'Açıklama', 'IP'];
        $rows = $logs->map(fn ($l) => [
            $l->created_at?->format('d.m.Y H:i:s') ?? '—',
            $l->user_name ?? 'Sistem',
            $l->role_name ?? '—',
            $l->module,
            $l->action_label,
            $l->result ?? 'basarili',
            $l->description ?? '—',
            $l->ip_address ?? '—',
        ])->all();

        AuditLog::record('denetim', 'export', "Denetim kayıtları ({$format}) dışa aktarıldı");

        if ($format === 'pdf') {
            return Pdf::loadView('rapor.pdf', [
                'title' => 'TTO Sistem Denetimi ve Aktivite Raporu',
                'headers' => $headers,
                'rows' => $rows,
                'generatedAt' => now()->format('d.m.Y H:i'),
                'generatedBy' => $request->user()->name,
            ])->setPaper('a4', 'landscape')->download('tto-denetim-raporu-'.now()->format('Ymd-His').'.pdf');
        }

        return new StreamedResponse(function () use ($headers, $rows) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headers));
            foreach ($rows as $r) {
                $writer->addRow(Row::fromValues(array_map('strval', $r)));
            }
            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="tto-denetim-raporu-'.now()->format('Ymd-His').'.xlsx"',
        ]);
    }

    private function filteredLogsQuery(Request $request)
    {
        return AuditLog::with('user.role')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('role'), fn ($q) => $q->where('role_name', $request->string('role')->toString()))
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->string('module')->toString()))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')->toString()))
            ->when($request->filled('result'), fn ($q) => $q->where('result', $request->string('result')->toString()))
            ->when($request->filled('ip'), fn ($q) => $q->where('ip_address', 'like', '%'.$request->ip.'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest('id');
    }
}
