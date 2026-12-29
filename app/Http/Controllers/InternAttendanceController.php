<?php

namespace App\Http\Controllers;

use App\Models\Intern;
use App\Models\InternAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InternAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $dateParam = (string) $request->query('tarih', today()->toDateString());
        try {
            $selectedDate = Carbon::parse($dateParam)->startOfDay();
        } catch (\Throwable) {
            $selectedDate = today();
        }

        $monthParam = (string) $request->query('ay', $selectedDate->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = $selectedDate->copy()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $activeInterns = Intern::query()
            ->with('supervisor')
            ->activeForAttendance()
            ->orderBy('full_name')
            ->get();

        $existingByIntern = InternAttendance::query()
            ->whereDate('date', $selectedDate->toDateString())
            ->get()
            ->keyBy('intern_id');

        $monthAttendances = InternAttendance::query()
            ->with('intern')
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy('intern_id');

        $summaryInternIds = $activeInterns->pluck('id')
            ->merge($monthAttendances->keys())
            ->unique()
            ->values();

        $summaryInterns = Intern::query()
            ->whereIn('id', $summaryInternIds)
            ->orderBy('full_name')
            ->get();

        $monthlySummary = $summaryInterns->map(function (Intern $intern) use ($monthAttendances) {
            $rows = $monthAttendances->get($intern->id, collect());
            $total = $rows->count();
            $geldi = $rows->where('status', 'geldi')->count();
            $gec = $rows->where('status', 'gec')->count();
            $izinli = $rows->where('status', 'izinli')->count();
            $gelmedi = $rows->where('status', 'gelmedi')->count();
            $rate = $total > 0 ? round((($geldi + $gec) / $total) * 100, 1) : null;

            return [
                'intern' => $intern,
                'total' => $total,
                'geldi' => $geldi,
                'gec' => $gec,
                'izinli' => $izinli,
                'gelmedi' => $gelmedi,
                'rate' => $rate,
            ];
        });

        return view('stajyer.devam', [
            'selectedDate' => $selectedDate,
            'monthStart' => $monthStart,
            'activeInterns' => $activeInterns,
            'existingByIntern' => $existingByIntern,
            'monthlySummary' => $monthlySummary,
            'attendanceStatuses' => InternAttendance::statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'entries' => ['required', 'array'],
            'entries.*.status' => ['nullable', Rule::in(array_keys(InternAttendance::statuses()))],
            'entries.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $date = Carbon::parse($data['date'])->toDateString();
        $userId = $request->user()?->id;
        $validInternIds = Intern::whereIn('id', array_keys($data['entries']))->pluck('id')->all();

        $savedCount = 0;

        DB::transaction(function () use ($data, $date, $userId, $validInternIds, &$savedCount) {
            foreach ($data['entries'] as $internId => $entry) {
                $internId = (int) $internId;
                if (! in_array($internId, $validInternIds, true)) {
                    continue;
                }

                $status = $entry['status'] ?? null;
                if (! $status) {
                    continue;
                }

                $existing = InternAttendance::query()
                    ->where('intern_id', $internId)
                    ->whereDate('date', $date)
                    ->first();

                $payload = [
                    'status' => $status,
                    'note' => isset($entry['note']) ? trim((string) $entry['note']) ?: null : null,
                    'recorded_by' => $userId,
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    InternAttendance::create(array_merge([
                        'intern_id' => $internId,
                        'date' => $date,
                    ], $payload));
                }
                $savedCount++;
            }
        });

        return redirect()->route('stajyer.devam', ['tarih' => $date])
            ->with('success', "{$savedCount} devam kaydı kaydedildi (".Carbon::parse($date)->format('d.m.Y').').');
    }
}
