<?php

namespace App\Http\Controllers\Yazisma;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CorrespondenceSetting;
use App\Models\DocumentRegister;
use App\Models\Email;
use App\Models\InvitationRecipient;
use App\Models\OfficialCorrespondence;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CorrespondenceDashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();

        // 8 Gerçek SQL İstatistik Kartı
        $stats = [
            'incoming_emails' => Email::visibleTo($user)->where('direction', 'incoming')->count(),
            'outgoing_emails' => Email::visibleTo($user)->where('direction', 'outgoing')->count(),
            'awaiting_official' => OfficialCorrespondence::visibleTo($user)->awaitingReply()->count(),
            'completed_official' => OfficialCorrespondence::visibleTo($user)->where('status', 'sonuclandirildi')->count(),
            'pending_invites' => InvitationRecipient::whereIn('status', ['gonderildi', 'teslim_edildi', 'katilim_bekleniyor'])->count(),
            'accepted_invites' => InvitationRecipient::where('status', 'katilim_onaylandi')->count(),
            'overdue_total' => OfficialCorrespondence::visibleTo($user)->overdue()->count(),
            'due_today' => OfficialCorrespondence::visibleTo($user)
                ->whereDate('due_date', $today)
                ->whereNotIn('status', ['sonuclandirildi', 'iptal_edildi', 'cevap_alindi', 'cevaplandi'])
                ->count(),
        ];

        // 1. Grafik: Aylık gelen/giden yazışma grafiği (son 6 ay)
        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $labels = [];
        $inSeries = [];
        $outSeries = [];
        $completedSeries = [];
        $hasMonthly = false;
        $hasCompleted = false;

        foreach ($months as $month) {
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();
            $labels[] = $month->translatedFormat('M Y');

            $inCount = Email::visibleTo($user)->where('direction', 'incoming')->whereBetween('created_at', [$start, $end])->count()
                + DocumentRegister::visibleTo($user)->where('direction', 'incoming')->whereBetween('created_at', [$start, $end])->count();
            $outCount = Email::visibleTo($user)->where('direction', 'outgoing')->whereBetween('created_at', [$start, $end])->count()
                + DocumentRegister::visibleTo($user)->where('direction', 'outgoing')->whereBetween('created_at', [$start, $end])->count();
            $doneCount = OfficialCorrespondence::visibleTo($user)->where('status', 'sonuclandirildi')->whereBetween('updated_at', [$start, $end])->count();

            if ($inCount > 0 || $outCount > 0) {
                $hasMonthly = true;
            }
            if ($doneCount > 0) {
                $hasCompleted = true;
            }
            $inSeries[] = $inCount;
            $outSeries[] = $outCount;
            $completedSeries[] = $doneCount;
        }

        $monthlyChart = $hasMonthly ? [
            'type' => 'bar',
            'data' => [
                'labels' => $labels,
                'datasets' => [
                    ['label' => 'Gelen Yazışma', 'data' => $inSeries],
                    ['label' => 'Giden Yazışma', 'data' => $outSeries],
                ],
            ],
        ] : null;

        $completedChart = $hasCompleted ? [
            'type' => 'line',
            'data' => [
                'labels' => $labels,
                'datasets' => [
                    ['label' => 'Sonuçlandırılan İşlem', 'data' => $completedSeries],
                ],
            ],
        ] : null;

        // 2. Grafik: Resmî yazı durum dağılımı
        $allLabels = array_merge(OfficialCorrespondence::expectedStatuses(), OfficialCorrespondence::outgoingStatuses());
        $statusRows = OfficialCorrespondence::visibleTo($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();
        $statusChart = $statusRows->isNotEmpty() ? [
            'type' => 'doughnut',
            'data' => [
                'labels' => $statusRows->pluck('status')->map(fn ($s) => $allLabels[$s] ?? $s)->all(),
                'datasets' => [['label' => 'Resmî Yazı', 'data' => $statusRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        // 3. Grafik: Kurumlara göre yazışma dağılımı (ilk 8 kurum)
        $instRows = OfficialCorrespondence::visibleTo($user)
            ->selectRaw('institution, COUNT(*) as total')
            ->groupBy('institution')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
        $institutionChart = $instRows->isNotEmpty() ? [
            'type' => 'bar',
            'data' => [
                'labels' => $instRows->pluck('institution')->all(),
                'datasets' => [['label' => 'Yazışma Sayısı', 'data' => $instRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
            ],
        ] : null;

        $recentIncoming = Email::visibleTo($user)->with('assignedPersonnel')
            ->where('direction', 'incoming')->latest('id')->limit(6)->get();

        $recentOutgoing = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->where('direction', 'outgoing')->latest('id')->limit(6)->get();

        $upcomingDeadlines = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$today, $today->copy()->addDays(14)])
            ->whereNotIn('status', ['sonuclandirildi', 'iptal_edildi', 'cevap_alindi', 'cevaplandi'])
            ->orderBy('due_date')->limit(6)->get();

        $overdueItems = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->overdue()->orderBy('due_date')->limit(6)->get();

        $recentLogs = $user->can('log.view')
            ? AuditLog::where('module', 'yazisma')->latest('id')->limit(8)->get()
            : collect();

        return view('yazisma.dashboard', compact(
            'stats', 'monthlyChart', 'statusChart', 'institutionChart', 'completedChart',
            'recentIncoming', 'recentOutgoing', 'upcomingDeadlines', 'overdueItems', 'recentLogs'
        ));
    }

    public function pending(Request $request)
    {
        $user = $request->user();
        $settings = CorrespondenceSetting::current();

        $awaitingOfficial = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->awaitingReply()->orderBy('due_date')->get();

        $unansweredInvites = InvitationRecipient::with('letter')
            ->whereIn('status', ['gonderildi', 'teslim_edildi', 'katilim_bekleniyor'])
            ->orderBy('sent_at')->get();

        $failedEmails = Email::visibleTo($user)->with('account')
            ->where('direction', 'outgoing')->where('status', 'basarisiz')
            ->latest('updated_at')->get();

        $unassignedEmails = Email::visibleTo($user)
            ->where('direction', 'incoming')
            ->whereNull('assigned_personnel_id')
            ->whereNotIn('status', ['tamamlandi', 'arsivlendi'])
            ->latest('id')->get();

        $staleItems = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->whereNotIn('status', ['sonuclandirildi', 'iptal_edildi'])
            ->where('updated_at', '<=', now()->subDays(max(1, (int) $settings->stale_days)))
            ->orderBy('updated_at')->get();

        return view('yazisma.bekleyen', compact(
            'awaitingOfficial', 'unansweredInvites', 'failedEmails', 'unassignedEmails', 'staleItems', 'settings'
        ));
    }

    public function overdue(Request $request)
    {
        $user = $request->user();
        $items = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->overdue()
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('subject', 'like', "%{$request->q}%")->orWhere('institution', 'like', "%{$request->q}%")->orWhere('tracking_no', 'like', "%{$request->q}%")))
            ->orderBy('due_date')
            ->paginate(20)->withQueryString();

        return view('yazisma.geciken', compact('items'));
    }

    public function archive(Request $request)
    {
        $user = $request->user();

        $archivedEmails = Email::visibleTo($user)
            ->where('status', 'arsivlendi')->latest('updated_at')->limit(50)->get();

        $archivedOfficial = OfficialCorrespondence::visibleTo($user)->with('responsible')
            ->whereIn('status', ['sonuclandirildi', 'iptal_edildi'])->latest('updated_at')->limit(50)->get();

        $archivedRegisters = DocumentRegister::visibleTo($user)
            ->where('status', 'arsivlendi')->latest('updated_at')->limit(50)->get();

        return view('yazisma.arsiv', compact('archivedEmails', 'archivedOfficial', 'archivedRegisters'));
    }
}
