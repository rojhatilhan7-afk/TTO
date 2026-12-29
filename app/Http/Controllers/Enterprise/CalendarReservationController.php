<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AssetMaintenance;
use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\OfficialCorrespondence;
use App\Models\PersonnelLeave;
use App\Models\ResourceReservation;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Models\User;
use App\Services\Notifications\CentralNotificationEngine;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CalendarReservationController extends Controller
{
    public const DEFAULT_RESOURCES = [
        ['type' => 'salon', 'name' => 'Konferans Salonu', 'capacity' => 80],
        ['type' => 'salon', 'name' => 'Toplantı Salonu', 'capacity' => 20],
        ['type' => 'salon', 'name' => 'TTO Eğitim Salonu', 'capacity' => 30],
        ['type' => 'arac', 'name' => 'Kurum Aracı 1', 'capacity' => 4],
        ['type' => 'ekipman', 'name' => 'Projeksiyon Cihazı', 'capacity' => 1],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $viewMode = in_array($request->query('gorunum'), ['ay', 'hafta', 'gun', 'liste', 'kaynak'], true)
            ? $request->query('gorunum') : 'ay';
        $anchor = $request->filled('tarih') ? Carbon::parse($request->query('tarih'))->startOfDay() : Carbon::today();
        $moduleFilter = $request->query('modul');
        $resourceTypeFilter = $request->query('kaynak_turu');
        $statusFilter = $request->query('durum');
        $search = trim((string) $request->query('q', ''));

        [$windowStart, $windowEnd] = $this->resolveWindow($viewMode, $anchor, $request);
        $events = $this->collectEvents($user, $moduleFilter, $search, $windowStart, $windowEnd);

        // Ay görünümü (Pzt-Paz ızgarası)
        $monthStart = $anchor->copy()->startOfMonth();
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $monthDays = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $iso = $d->toDateString();
            $monthDays[] = [
                'date' => $iso,
                'day' => $d->day,
                'in_month' => $d->month === $anchor->month,
                'is_today' => $d->isToday(),
                'events' => $events->where('date', $iso)->values(),
            ];
        }

        // Hafta görünümü (7 gün)
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->copy()->addDays($i);
            $iso = $d->toDateString();
            $weekDays[] = [
                'date' => $iso,
                'label' => $d->translatedFormat('D d M'),
                'is_today' => $d->isToday(),
                'events' => $events->where('date', $iso)->values(),
            ];
        }

        // Gün görünümü
        $dayEvents = $events->where('date', $anchor->toDateString())->values();

        // Rezervasyonlar ve Kaynak Zaman Çizelgesi (09:00 - 17:00)
        $reservations = ResourceReservation::with(['requester', 'approver'])
            ->when($resourceTypeFilter, fn ($q) => $q->where('resource_type', $resourceTypeFilter))
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest('start_at')
            ->paginate(20)->withQueryString();

        $dayReservations = ResourceReservation::with('requester')
            ->whereIn('status', ['onay_bekliyor', 'onaylandi', 'teslim_edildi'])
            ->whereDate('start_at', '<=', $anchor->toDateString())
            ->whereDate('end_at', '>=', $anchor->toDateString())
            ->get();

        $resourceList = collect(self::DEFAULT_RESOURCES)->pluck('name')
            ->merge($dayReservations->pluck('resource_name'))
            ->unique()->values();
        $hours = range(9, 17);
        $resourceMatrix = [];
        foreach ($resourceList as $resName) {
            $row = [];
            foreach ($hours as $h) {
                $slotStart = $anchor->copy()->setTime($h, 0);
                $slotEnd = $anchor->copy()->setTime($h + 1, 0);
                $hit = $dayReservations->first(fn ($r) => $r->resource_name === $resName && $r->start_at < $slotEnd && $r->end_at > $slotStart);
                $row[$h] = $hit;
            }
            $resourceMatrix[$resName] = $row;
        }

        return view('takvim.index', [
            'viewMode' => $viewMode,
            'anchor' => $anchor,
            'events' => $events,
            'monthDays' => $monthDays,
            'weekDays' => $weekDays,
            'dayEvents' => $dayEvents,
            'reservations' => $reservations,
            'resourceMatrix' => $resourceMatrix,
            'hours' => $hours,
            'defaultResources' => self::DEFAULT_RESOURCES,
            'moduleFilter' => $moduleFilter,
            'resourceTypeFilter' => $resourceTypeFilter,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'windowStart' => $windowStart,
            'windowEnd' => $windowEnd,
        ]);
    }

    public function storeEvent(Request $request, CentralNotificationEngine $notifications): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'module' => ['required', 'string', 'max:50'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'location' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $event = DB::transaction(function () use ($data, $request) {
            $created = CalendarEvent::create(array_merge($data, ['created_by' => $request->user()->id]));
            AuditLog::record(
                'takvim',
                'create',
                "Takvim etkinliği oluşturuldu: {$created->title} ({$created->start_at->format('d.m.Y H:i')})",
                $created,
                null,
                [
                    'title' => $created->title,
                    'module' => $created->module,
                    'start_at' => $created->start_at->toDateTimeString(),
                    'end_at' => $created->end_at?->toDateTimeString(),
                    'location' => $created->location,
                ]
            );

            return $created;
        });

        $notifications->notifyCalendarEvent($event, 'created', $request->user());

        return back()->with('success', 'Takvim etkinliği oluşturuldu.');
    }

    /** Etkinlik düzenleme (sahiplik / RBAC kontrolü, çakışma kontrolü, transaction, AuditLog). */
    public function updateEvent(Request $request, CalendarEvent $etkinlik, CentralNotificationEngine $notifications): RedirectResponse|JsonResponse
    {
        abort_unless($this->canManageEvent($request->user(), $etkinlik), 403, 'Yalnızca kendi oluşturduğunuz etkinlikleri düzenleyebilirsiniz.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'module' => ['required', 'string', 'max:50'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'location' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $newStart = Carbon::parse($data['start_at']);
        $newEnd = ! empty($data['end_at']) ? Carbon::parse($data['end_at']) : $newStart->copy()->addHour();
        $location = trim((string) ($data['location'] ?? ''));

        // Konum bir kurumsal kaynak ise onaylı/bekleyen rezervasyon çakışmasını kontrol et
        if ($location !== '') {
            $conflict = ResourceReservation::where('resource_name', $location)
                ->whereIn('status', ['onay_bekliyor', 'onaylandi', 'teslim_edildi'])
                ->where('start_at', '<', $newEnd)
                ->where('end_at', '>', $newStart)
                ->first();
            if ($conflict) {
                $msg = "Kaynak çakışması: “{$location}” ".$conflict->start_at->format('d.m.Y H:i').' – '.$conflict->end_at->format('H:i').' aralığında rezerve edilmiş.';
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => $msg], 422);
                }

                return back()->withInput()->withErrors(['reservation' => $msg]);
            }
        }

        $old = [
            'title' => $etkinlik->title,
            'module' => $etkinlik->module,
            'start_at' => $etkinlik->start_at?->toDateTimeString(),
            'end_at' => $etkinlik->end_at?->toDateTimeString(),
            'location' => $etkinlik->location,
        ];

        DB::transaction(function () use ($etkinlik, $data, $old) {
            $etkinlik->update($data);
            $new = [
                'title' => $etkinlik->title,
                'module' => $etkinlik->module,
                'start_at' => $etkinlik->start_at?->toDateTimeString(),
                'end_at' => $etkinlik->end_at?->toDateTimeString(),
                'location' => $etkinlik->location,
            ];
            AuditLog::record(
                'takvim',
                'update',
                "Takvim etkinliği güncellendi: {$etkinlik->title}",
                $etkinlik,
                $old,
                $new
            );
        });

        $notifications->notifyCalendarEvent($etkinlik->fresh(), 'updated', $request->user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $etkinlik->id]);
        }

        return back()->with('success', 'Takvim etkinliği güncellendi.');
    }

    /** Ay görünümünden sürükle-bırak ile etkinlik tarihini değiştirir (Sahiplik + RBAC + AuditLog). */
    public function moveEvent(Request $request, CalendarEvent $etkinlik, CentralNotificationEngine $notifications): JsonResponse
    {
        abort_unless($this->canManageEvent($request->user(), $etkinlik), 403, 'Bu etkinliği taşıma yetkiniz bulunmuyor.');

        $data = $request->validate(['target_date' => ['required', 'date']]);
        $target = Carbon::parse($data['target_date']);
        $oldStart = $etkinlik->start_at->copy();
        $oldEnd = $etkinlik->end_at?->copy();
        $newStart = $target->copy()->setTime($oldStart->hour, $oldStart->minute);
        $diff = $oldStart->diffInMinutes($newStart, false);
        $newEnd = $oldEnd ? $oldEnd->copy()->addMinutes($diff) : null;

        DB::transaction(function () use ($etkinlik, $oldStart, $oldEnd, $newStart, $newEnd) {
            $etkinlik->update(['start_at' => $newStart, 'end_at' => $newEnd]);
            AuditLog::record(
                'takvim',
                'update',
                "Takvim etkinliği taşındı: {$etkinlik->title} ({$oldStart->format('d.m.Y H:i')} → {$newStart->format('d.m.Y H:i')})",
                $etkinlik,
                ['start_at' => $oldStart->toDateTimeString(), 'end_at' => $oldEnd?->toDateTimeString()],
                ['start_at' => $newStart->toDateTimeString(), 'end_at' => $newEnd?->toDateTimeString()]
            );
        });

        $notifications->notifyCalendarEvent($etkinlik->fresh(), 'updated', $request->user());

        return response()->json(['ok' => true, 'new_date' => $newStart->toDateString()]);
    }

    public function destroyEvent(Request $request, CalendarEvent $etkinlik, CentralNotificationEngine $notifications): RedirectResponse
    {
        abort_unless($this->canManageEvent($request->user(), $etkinlik), 403, 'Yalnızca kendi oluşturduğunuz etkinlikleri silebilirsiniz.');

        $snapshot = [
            'title' => $etkinlik->title,
            'module' => $etkinlik->module,
            'start_at' => $etkinlik->start_at?->toDateTimeString(),
            'end_at' => $etkinlik->end_at?->toDateTimeString(),
        ];

        $notifications->notifyCalendarEvent($etkinlik, 'cancelled', $request->user());

        DB::transaction(function () use ($etkinlik, $snapshot) {
            AuditLog::record('takvim', 'delete', "Takvim etkinliği silindi: {$etkinlik->title}", $etkinlik, $snapshot, null);
            $etkinlik->delete();
        });

        return back()->with('success', 'Takvim etkinliği silindi.');
    }

    /**
     * Kaynak bazlı deterministik MySQL Advisory Lock (GET_LOCK) + Transaction + lockForUpdate
     * ile boş aralık dahil eşzamanlı ve kapasite kontrollü kaynak rezervasyonu.
     */
    public function storeReservation(Request $request, CentralNotificationEngine $notifications): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'resource_type' => ['required', 'in:salon,arac,ekipman'],
            'resource_name' => ['required', 'string', 'max:160'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'purpose' => ['required', 'string', 'max:255'],
            'participants_count' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'resource_capacity' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'vehicle_plate' => ['nullable', 'string', 'max:30'],
            'related_type' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Kapasite kontrolü
        $knownCap = collect(self::DEFAULT_RESOURCES)->firstWhere('name', $data['resource_name'])['capacity'] ?? null;
        $cap = $data['resource_capacity'] ?? $knownCap;
        if ($cap && ! empty($data['participants_count']) && (int) $data['participants_count'] > (int) $cap) {
            $msg = "Kapasite yetersiz: “{$data['resource_name']}” kapasitesi {$cap} kişidir, {$data['participants_count']} katılımcı için rezerve edilemez.";
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withInput()->withErrors(['reservation' => $msg]);
        }

        $lockKey = 'tto_res_'.md5(mb_strtolower(trim($data['resource_type'].':'.$data['resource_name'])));
        $connection = DB::connection();
        $isMysql = $connection->getDriverName() === 'mysql';
        $lockAcquired = false;

        try {
            if ($isMysql) {
                $row = $connection->selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lockKey]);
                $lockAcquired = (int) ($row->acquired ?? 0) === 1;
                if (! $lockAcquired) {
                    throw new \RuntimeException('Kaynak şu anda başka bir işlem tarafından rezerve ediliyor. Lütfen birkaç saniye sonra tekrar deneyin.');
                }
            }

            $res = $connection->transaction(function () use ($data, $cap, $request) {
                $conflict = ResourceReservation::where('resource_type', $data['resource_type'])
                    ->where('resource_name', $data['resource_name'])
                    ->whereIn('status', ['onay_bekliyor', 'onaylandi', 'teslim_edildi'])
                    ->where('start_at', '<', $data['end_at'])
                    ->where('end_at', '>', $data['start_at'])
                    ->lockForUpdate()
                    ->first();

                if ($conflict) {
                    throw new \RuntimeException(
                        "Çakışma tespit edildi: “{$data['resource_name']}” kaynağı ".
                        $conflict->start_at->format('d.m.Y H:i').' – '.$conflict->end_at->format('H:i').
                        " aralığında “{$conflict->purpose}” için zaten rezerve edilmiş."
                    );
                }

                return ResourceReservation::create(array_merge($data, [
                    'resource_capacity' => $cap,
                    'requested_by' => $request->user()->id,
                    'status' => 'onay_bekliyor',
                ]));
            });

            AuditLog::record('takvim', 'create', "Rezervasyon talebi oluşturuldu: {$res->resource_name} ({$res->start_at->format('d.m.Y H:i')})", $res);
            $notifications->notifyReservation($res, 'created', $request->user());
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'Çakışma tespit edildi')) {
                $notifications->notifyReservationConflict($data['resource_name'], $data['start_at'], $e->getMessage(), $request->user());
            }
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
            }

            return back()->withInput()->withErrors(['reservation' => $e->getMessage()]);
        } finally {
            if ($isMysql && $lockAcquired) {
                try {
                    $connection->selectOne('SELECT RELEASE_LOCK(?)', [$lockKey]);
                } catch (\Throwable) {
                    // Bağlantı kapandıysa MySQL kilidi otomatik bırakır.
                }
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $res->id], 201);
        }

        return redirect()->route('takvim.index', ['gorunum' => 'kaynak', 'tarih' => Carbon::parse($data['start_at'])->toDateString()])
            ->with('success', 'Rezervasyon talebi oluşturuldu ve onaya gönderildi.');
    }

    public function decideReservation(Request $request, ResourceReservation $rezervasyon, CentralNotificationEngine $notifications): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:onaylandi,reddedildi,teslim_edildi,iade_edildi']]);
        $rezervasyon->update([
            'status' => $data['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        AuditLog::record('takvim', $data['decision'] === 'reddedildi' ? 'reject' : 'approve', "Rezervasyon güncellendi ({$rezervasyon->resource_name} → {$data['decision']})", $rezervasyon);
        $notifications->notifyReservation($rezervasyon->fresh(), $data['decision'], $request->user());

        return back()->with('success', 'Rezervasyon durumu güncellendi.');
    }

    public function cancelReservation(Request $request, ResourceReservation $rezervasyon, CentralNotificationEngine $notifications): RedirectResponse
    {
        abort_unless($rezervasyon->requested_by === $request->user()->id || $request->user()->can('takvim.approve'), 403);
        $data = $request->validate(['cancelled_reason' => ['nullable', 'string', 'max:400']]);
        $rezervasyon->update([
            'status' => 'iptal',
            'cancelled_reason' => $data['cancelled_reason'] ?? 'Kullanıcı tarafından iptal edildi',
        ]);
        AuditLog::record('takvim', 'update', "Rezervasyon iptal edildi: {$rezervasyon->resource_name}", $rezervasyon);
        $notifications->notifyReservation($rezervasyon->fresh(), 'iptal', $request->user());

        return back()->with('warning', 'Rezervasyon iptal edildi.');
    }

    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $viewMode = in_array($request->query('gorunum'), ['ay', 'hafta', 'gun', 'liste', 'kaynak'], true)
            ? $request->query('gorunum') : 'ay';
        $anchor = $request->filled('tarih') ? Carbon::parse($request->query('tarih'))->startOfDay() : Carbon::today();
        [$windowStart, $windowEnd] = $this->resolveWindow($viewMode, $anchor, $request);
        $events = $this->collectEvents($request->user(), $request->query('modul'), trim((string) $request->query('q', '')), $windowStart, $windowEnd);

        $headers = ['Tarih', 'Saat', 'Modül', 'Başlık', 'Konum / Kaynak', 'Durum'];
        $rows = $events->map(fn ($e) => [$e['date'], $e['time'], strtoupper($e['module']), $e['title'], $e['location'] ?? '—', $e['status'] ?? 'aktif'])->all();

        if ($format === 'pdf') {
            return Pdf::loadView('rapor.pdf', [
                'title' => 'TTO Kurumsal Takvim ve Rezervasyon Listesi',
                'headers' => $headers,
                'rows' => $rows,
                'generatedAt' => now()->format('d.m.Y H:i'),
                'generatedBy' => $request->user()->name,
            ])->setPaper('a4', 'landscape')->download('tto-takvim-'.now()->format('Ymd-His').'.pdf');
        }

        return new StreamedResponse(function () use ($headers, $rows) {
            $w = new XlsxWriter();
            $w->openToFile('php://output');
            $w->addRow(Row::fromValues($headers));
            foreach ($rows as $r) {
                $w->addRow(Row::fromValues(array_map('strval', $r)));
            }
            $w->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="tto-takvim-'.now()->format('Ymd-His').'.xlsx"',
        ]);
    }

    private function canManageEvent(User $user, CalendarEvent $etkinlik): bool
    {
        return $etkinlik->created_by === $user->id
            || $user->isSuperAdmin()
            || $user->can('takvim.approve');
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function resolveWindow(string $viewMode, Carbon $anchor, Request $request): array
    {
        if ($request->filled('baslangic') && $request->filled('bitis')) {
            return [
                Carbon::parse($request->query('baslangic'))->startOfDay(),
                Carbon::parse($request->query('bitis'))->endOfDay(),
            ];
        }

        return match ($viewMode) {
            'hafta' => [
                $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                $anchor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
            ],
            'gun', 'kaynak' => [
                $anchor->copy()->startOfDay(),
                $anchor->copy()->endOfDay(),
            ],
            'liste' => [
                $anchor->copy()->startOfMonth()->startOfDay(),
                $anchor->copy()->endOfMonth()->endOfDay(),
            ],
            default => [
                $anchor->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
            ],
        };
    }

    private function collectEvents(User $user, ?string $moduleFilter, string $search, Carbon $windowStart, Carbon $windowEnd): Collection
    {
        $events = collect();
        $startDateStr = $windowStart->toDateString();
        $endDateStr = $windowEnd->toDateString();

        $calQuery = CalendarEvent::query()
            ->when($moduleFilter, fn ($q) => $q->where('module', $moduleFilter))
            ->where('start_at', '<=', $windowEnd)
            ->where(fn ($q) => $q->whereNull('end_at')->where('start_at', '>=', $windowStart)->orWhere('end_at', '>=', $windowStart))
            ->orderBy('start_at')
            ->get();

        foreach ($calQuery as $e) {
            $canManage = $this->canManageEvent($user, $e);
            $events->push([
                'id' => $e->id,
                'is_calendar_event' => true,
                'can_manage' => $canManage,
                'draggable' => $canManage,
                'date' => $e->start_at->toDateString(),
                'start_input' => $e->start_at->format('Y-m-d\TH:i'),
                'end_input' => $e->end_at?->format('Y-m-d\TH:i') ?? '',
                'hour' => $e->start_at->hour,
                'time' => $e->start_at->format('H:i'),
                'module' => $e->module,
                'color' => '#2563EB',
                'title' => $e->title,
                'location' => $e->location,
                'status' => 'aktif',
                'url' => null,
                'meta' => $e->description,
            ]);
        }

        if (! $moduleFilter || $moduleFilter === 'rezervasyon') {
            $resList = ResourceReservation::with('requester')
                ->where('status', '!=', 'iptal')
                ->where('start_at', '<=', $windowEnd)
                ->where('end_at', '>=', $windowStart)
                ->orderBy('start_at')
                ->get();
            foreach ($resList as $r) {
                $events->push([
                    'id' => $r->id,
                    'is_reservation' => true,
                    'can_manage' => false,
                    'draggable' => false,
                    'date' => $r->start_at->toDateString(),
                    'hour' => $r->start_at->hour,
                    'time' => $r->start_at->format('H:i').'-'.$r->end_at->format('H:i'),
                    'module' => 'rezervasyon',
                    'color' => '#0EA5E9',
                    'title' => "{$r->resource_name}: {$r->purpose}",
                    'location' => strtoupper($r->resource_type),
                    'status' => $r->status,
                    'requester' => $r->requester?->name,
                    'participants' => $r->participants_count,
                    'url' => null,
                    'meta' => $r->notes,
                ]);
            }
        }

        if ((! $moduleFilter || $moduleFilter === 'egitim') && $user->can('egitim.view')) {
            foreach (TtoTraining::whereNotNull('start_date')->whereBetween('start_date', [$startDateStr, $endDateStr])->orderBy('start_date')->get() as $t) {
                $events->push(['draggable' => false, 'date' => $t->start_date->toDateString(), 'hour' => 9, 'time' => $t->start_time ?: '09:00', 'module' => 'egitim', 'color' => '#16A34A', 'title' => "{$t->code} · {$t->title}", 'location' => $t->location, 'status' => $t->status, 'url' => route('egitim.show', $t), 'meta' => $t->trainer_name]);
            }
        }

        if ((! $moduleFilter || $moduleFilter === 'proje') && $user->can('proje.view') && Schema::hasTable('tto_projects')) {
            foreach (TtoProject::whereNotNull('end_date')->whereBetween('end_date', [$startDateStr, $endDateStr])->orderBy('end_date')->get() as $p) {
                $events->push(['draggable' => false, 'date' => $p->end_date->toDateString(), 'hour' => 17, 'time' => '17:00', 'module' => 'proje', 'color' => '#7C3AED', 'title' => "Proje Teslim: {$p->project_no}", 'location' => $p->institution, 'status' => $p->status, 'url' => route('proje.show', $p), 'meta' => $p->title]);
            }
        }

        if ((! $moduleFilter || $moduleFilter === 'yazisma') && $user->can('correspondence.view')) {
            foreach (OfficialCorrespondence::visibleTo($user)->whereNotNull('due_date')->whereBetween('due_date', [$startDateStr, $endDateStr])->orderBy('due_date')->get() as $c) {
                $events->push(['draggable' => false, 'date' => $c->due_date->toDateString(), 'hour' => 16, 'time' => '16:00', 'module' => 'yazisma', 'color' => '#DC2626', 'title' => "Son Tarih: {$c->tracking_no}", 'location' => $c->institution, 'status' => $c->status, 'url' => route($c->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $c), 'meta' => $c->subject]);
            }
        }

        if ((! $moduleFilter || $moduleFilter === 'fsmh') && $user->can('fsmh.view')) {
            foreach (TtoIpRecord::whereNotNull('deadline_date')->whereBetween('deadline_date', [$startDateStr, $endDateStr])->orderBy('deadline_date')->get() as $ip) {
                $events->push(['draggable' => false, 'date' => $ip->deadline_date->toDateString(), 'hour' => 15, 'time' => '15:00', 'module' => 'fsmh', 'color' => '#F59E0B', 'title' => "FSMH: {$ip->record_no}", 'location' => $ip->registry_office, 'status' => $ip->status, 'url' => route('fsmh.show', $ip), 'meta' => $ip->title]);
            }
        }

        if ((! $moduleFilter || $moduleFilter === 'ik') && $user->can('ik.view') && Schema::hasTable('personnel_leaves')) {
            foreach (PersonnelLeave::with('personnel')->where('status', 'onaylandi')->whereBetween('start_date', [$startDateStr, $endDateStr])->orderBy('start_date')->get() as $lv) {
                $events->push(['draggable' => false, 'date' => $lv->start_date->toDateString(), 'hour' => 9, 'time' => 'Tam Gün', 'module' => 'ik', 'color' => '#64748B', 'title' => "İzin/Görev: {$lv->personnel?->full_name}", 'location' => $lv->leave_type, 'status' => $lv->status, 'url' => route('ik.izinler.index'), 'meta' => $lv->reason]);
            }
        }

        if ((! $moduleFilter || $moduleFilter === 'bakim') && $user->can('demirbas.view') && Schema::hasTable('asset_maintenances')) {
            foreach (AssetMaintenance::with('asset')->whereNotNull('started_at')->whereBetween('started_at', [$windowStart, $windowEnd])->orderBy('started_at')->get() as $m) {
                $events->push(['draggable' => false, 'date' => $m->started_at->toDateString(), 'hour' => 10, 'time' => '10:00', 'module' => 'bakim', 'color' => '#EA580C', 'title' => "Bakım: {$m->asset?->asset_no}", 'location' => $m->vendor, 'status' => $m->status, 'url' => $m->asset ? route('demirbas.show', $m->asset) : null, 'meta' => $m->description]);
            }
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $events = $events->filter(fn ($e) => str_contains(mb_strtolower($e['title'].' '.($e['location'] ?? '').' '.($e['meta'] ?? '')), $needle));
        }

        return $events->sortBy(['date', 'time'])->values();
    }
}
