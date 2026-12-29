<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Intern;
use App\Models\InternActivity;
use App\Models\Personnel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InternController extends Controller
{
    public function index(Request $request): View
    {
        $query = Intern::query()->with('supervisor');

        if ($q = trim((string) $request->query('q', ''))) {
            $term = "%{$q}%";
            $query->where(function ($sub) use ($term) {
                $sub->where('full_name', 'like', $term)
                    ->orWhere('university', 'like', $term)
                    ->orWhere('department', 'like', $term)
                    ->orWhere('duty_area', 'like', $term);
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        if ($type = trim((string) $request->query('type', ''))) {
            $query->where('type', $type);
        }

        if ($supervisorId = $request->query('supervisor_id')) {
            $query->where('supervisor_id', $supervisorId);
        }

        $interns = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        $counts = Intern::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $today = Carbon::today();
        $endingSoonCount = Intern::query()
            ->whereIn('status', ['staj_basladi', 'devam_ediyor'])
            ->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])
            ->count();

        $stats = [
            'total' => $counts->sum(),
            'active' => (int) (($counts['staj_basladi'] ?? 0) + ($counts['devam_ediyor'] ?? 0)),
            'pending' => (int) (($counts['basvuru_alindi'] ?? 0) + ($counts['degerlendiriliyor'] ?? 0) + ($counts['kabul_edildi'] ?? 0)),
            'completed' => (int) ($counts['tamamlandi'] ?? 0),
            'ending_soon' => $endingSoonCount,
        ];

        $supervisors = Personnel::query()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->pluck('full_name', 'id');

        return view('stajyer.index', [
            'interns' => $interns,
            'statuses' => Intern::statuses(),
            'types' => Intern::types(),
            'supervisors' => $supervisors,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('stajyer.form', [
            'stajyer' => new Intern(['type' => 'zorunlu', 'status' => 'basvuru_alindi']),
            'statuses' => Intern::statuses(),
            'types' => Intern::types(),
            'supervisors' => Personnel::active()->orderBy('first_name')->get()->pluck('full_name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $stajyer = Intern::create($data);

        return redirect()->route('stajyer.show', $stajyer)
            ->with('success', "Stajyer kaydı oluşturuldu: {$stajyer->full_name}");
    }

    public function show(Intern $stajyer): View
    {
        $stajyer->load(['supervisor', 'activities.creator', 'attendances']);

        $attendanceSummary = [
            'total' => $stajyer->attendances->count(),
            'geldi' => $stajyer->attendances->where('status', 'geldi')->count(),
            'gec' => $stajyer->attendances->where('status', 'gec')->count(),
            'izinli' => $stajyer->attendances->where('status', 'izinli')->count(),
            'gelmedi' => $stajyer->attendances->where('status', 'gelmedi')->count(),
        ];
        $attendanceSummary['rate'] = $attendanceSummary['total'] > 0
            ? round((($attendanceSummary['geldi'] + $attendanceSummary['gec']) / $attendanceSummary['total']) * 100, 1)
            : null;

        $totalActivityHours = (float) $stajyer->activities->sum('hours');

        $documents = collect();
        if (class_exists(\App\Models\Document::class) && Schema::hasTable('documents')) {
            $documents = \App\Models\Document::query()
                ->where('attachable_type', 'stajyer')
                ->where('attachable_id', $stajyer->id)
                ->latest('id')
                ->get();
        }

        $logs = AuditLog::query()
            ->where('record_type', 'Intern')
            ->where('record_id', $stajyer->id)
            ->latest('id')
            ->limit(25)
            ->get();

        return view('stajyer.show', [
            'stajyer' => $stajyer,
            'attendanceSummary' => $attendanceSummary,
            'totalActivityHours' => $totalActivityHours,
            'allowedTransitions' => $stajyer->allowedNextStatuses(),
            'statuses' => Intern::statuses(),
            'statusTones' => Intern::statusTones(),
            'documents' => $documents,
            'logs' => $logs,
        ]);
    }

    public function edit(Intern $stajyer): View
    {
        $allowedKeys = array_unique(array_merge([$stajyer->status], $stajyer->allowedNextStatuses()));
        $availableStatuses = array_intersect_key(Intern::statuses(), array_flip($allowedKeys));

        return view('stajyer.form', [
            'stajyer' => $stajyer,
            'statuses' => $availableStatuses,
            'types' => Intern::types(),
            'supervisors' => Personnel::orderBy('first_name')->get()->pluck('full_name', 'id'),
        ]);
    }

    public function update(Request $request, Intern $stajyer): RedirectResponse
    {
        $data = $this->validatedData($request);

        if (! $stajyer->canTransitionTo($data['status'])) {
            $targetLabel = Intern::statuses()[$data['status']] ?? $data['status'];

            return redirect()->back()
                ->withInput()
                ->withErrors(['status' => "“{$stajyer->status_label}” durumundan “{$targetLabel}” durumuna geçiş yapılamaz."]);
        }

        $stajyer->update($data);

        return redirect()->route('stajyer.show', $stajyer)
            ->with('success', "Stajyer bilgileri güncellendi: {$stajyer->full_name}");
    }

    public function transition(Request $request, Intern $stajyer): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Intern::statuses()))],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetStatus = $data['status'];
        if (! $stajyer->canTransitionTo($targetStatus) || $targetStatus === $stajyer->status) {
            $targetLabel = Intern::statuses()[$targetStatus] ?? $targetStatus;

            return redirect()->route('stajyer.show', $stajyer)
                ->with('error', "“{$stajyer->status_label}” durumundan “{$targetLabel}” durumuna geçiş yapılamaz.");
        }

        $oldStatus = $stajyer->status;
        $oldLabel = $stajyer->status_label;
        $newLabel = Intern::statuses()[$targetStatus];

        $stajyer->status = $targetStatus;
        if (array_key_exists('decision_note', $data) && $data['decision_note'] !== null && trim($data['decision_note']) !== '') {
            $stajyer->decision_note = trim($data['decision_note']);
        }
        $stajyer->saveQuietly();

        AuditLog::record(
            'stajyer',
            'update',
            "Stajyer durumu değiştirildi ({$stajyer->full_name}): {$oldLabel} → {$newLabel}",
            $stajyer,
            ['status' => $oldStatus],
            ['status' => $targetStatus, 'decision_note' => $stajyer->decision_note]
        );

        return redirect()->route('stajyer.show', $stajyer)
            ->with('success', "Durum güncellendi: {$newLabel}");
    }

    public function storeActivity(Request $request, Intern $stajyer): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
        ]);

        $stajyer->activities()->create(array_merge($data, [
            'created_by' => $request->user()?->id,
        ]));

        return redirect()->route('stajyer.show', $stajyer)
            ->with('success', 'Faaliyet kaydı eklendi.');
    }

    public function destroyActivity(Intern $stajyer, InternActivity $faaliyet): RedirectResponse
    {
        if ($faaliyet->intern_id !== $stajyer->id) {
            abort(404);
        }

        $faaliyet->delete();

        return redirect()->route('stajyer.show', $stajyer)
            ->with('success', 'Faaliyet kaydı silindi.');
    }

    public function certificate(Request $request, Intern $stajyer): Response|RedirectResponse
    {
        if ($stajyer->status !== 'tamamlandi') {
            $message = 'Tamamlama belgesi yalnızca stajı tamamlanan stajyerler için oluşturulabilir.';
            if ($request->expectsJson()) {
                return response(['message' => $message], 422);
            }

            return redirect()->route('stajyer.show', $stajyer)->with('error', $message);
        }

        $stajyer->load(['supervisor', 'attendances', 'activities']);

        $attendedDays = $stajyer->attendances->whereIn('status', ['geldi', 'gec'])->count();
        $totalHours = (float) $stajyer->activities->sum('hours');

        AuditLog::record(
            'stajyer',
            'export',
            "Staj tamamlama belgesi oluşturuldu: {$stajyer->full_name}",
            $stajyer
        );

        $pdf = Pdf::loadView('stajyer.tamamlama-belgesi', [
            'stajyer' => $stajyer,
            'attendedDays' => $attendedDays,
            'totalHours' => $totalHours,
            'issuedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $filename = 'staj-tamamlama-belgesi-'.$stajyer->id.'.pdf';

        return $pdf->stream($filename);
    }

    public function calendar(Request $request): View
    {
        $monthParam = (string) $request->query('ay', now()->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $interns = Intern::query()
            ->with('supervisor')
            ->whereIn('status', ['kabul_edildi', 'staj_basladi', 'devam_ediyor', 'tamamlandi'])
            ->where('start_date', '<=', $monthEnd->toDateString())
            ->where('end_date', '>=', $monthStart->toDateString())
            ->orderBy('start_date')
            ->get();

        // Pazartesi (1) - Pazar (7) takvim ızgarası
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $weeks = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $dayStr = $cursor->toDateString();
                $starting = $interns->filter(fn (Intern $in) => $in->start_date?->toDateString() === $dayStr)->values();
                $ending = $interns->filter(fn (Intern $in) => $in->end_date?->toDateString() === $dayStr)->values();
                $activeCount = $interns->filter(fn (Intern $in) => $in->start_date && $in->end_date
                    && $in->start_date->lte($cursor) && $in->end_date->gte($cursor))->count();

                $week[] = [
                    'date' => $cursor->copy(),
                    'in_month' => $cursor->month === $monthStart->month,
                    'is_today' => $cursor->isToday(),
                    'starting' => $starting,
                    'ending' => $ending,
                    'active_count' => $activeCount,
                ];
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return view('stajyer.takvim', [
            'monthStart' => $monthStart,
            'prevMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
            'weeks' => $weeks,
            'interns' => $interns,
        ]);
    }

    public function destroy(Intern $stajyer): RedirectResponse
    {
        $name = $stajyer->full_name;
        $stajyer->delete();

        return redirect()->route('stajyer.index')
            ->with('success', "Stajyer kaydı silindi: {$name}");
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'university' => ['required', 'string', 'max:190'],
            'faculty' => ['nullable', 'string', 'max:190'],
            'department' => ['required', 'string', 'max:190'],
            'grade' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'type' => ['required', Rule::in(array_keys(Intern::types()))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'supervisor_id' => ['nullable', 'exists:personnel,id'],
            'duty_area' => ['nullable', 'string', 'max:190'],
            'status' => ['required', Rule::in(array_keys(Intern::statuses()))],
            'decision_note' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }
}
