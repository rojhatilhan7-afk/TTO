<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\NotificationPreference;
use App\Models\NotificationRule;
use App\Services\NotificationGenerator;
use App\Services\Notifications\CentralNotificationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function index(Request $request, CentralNotificationEngine $engine)
    {
        Cache::remember('notifications.generated', 300, function () use ($engine) {
            $engine->run();

            return true;
        });

        if (Schema::hasTable('notification_rules')) {
            NotificationRule::ensureDefaults();
        }

        $user = $request->user();
        $tab = $request->query('sekme', 'bildirimler');

        $notifications = $user->notifications()
            ->when($request->query('durum') === 'okunmamis', fn ($q) => $q->whereNull('read_at'))
            ->latest()->paginate(20)->withQueryString();

        $rules = Schema::hasTable('notification_rules') ? NotificationRule::orderBy('id')->get() : collect();
        $preferences = Schema::hasTable('notification_preferences')
            ? NotificationPreference::where('user_id', $user->id)->get()->keyBy('category')
            : collect();

        $canManage = $user->isSuperAdmin() || $user->can('ayar.manage');
        $deliveries = ($canManage && Schema::hasTable('notification_deliveries'))
            ? NotificationDelivery::with('user')
                ->when($request->filled('kategori'), fn ($q) => $q->where('category', $request->kategori))
                ->when($request->filled('kanal'), fn ($q) => $q->where('channel', $request->kanal))
                ->when($request->filled('teslim_durum'), fn ($q) => $q->where('status', $request->teslim_durum))
                ->latest('id')
                ->paginate(25, ['*'], 'gecmis_sayfa')->withQueryString()
            : collect();

        return view('bildirim.index', [
            'notifications' => $notifications,
            'unread' => $user->unreadNotifications()->count(),
            'rules' => $rules,
            'preferences' => $preferences,
            'deliveries' => $deliveries,
            'canManage' => $canManage,
            'activeTab' => $tab,
        ]);
    }

    /** Üst menü bildirim zili için hafif anlık polling uç noktası. */
    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'latest' => $user->notifications()->latest()->limit(5)->get()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Bildirim',
                'body' => $n->data['body'] ?? '',
                'tone' => $n->data['tone'] ?? 'primary',
                'icon' => $n->data['icon'] ?? 'bi-bell',
                'url' => route('bildirim.ac', $n->id),
                'read' => $n->read_at !== null,
                'time' => $n->created_at->diffForHumans(),
            ])->all(),
        ]);
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $wasUnread = $notification->read_at === null;
        $notification->markAsRead();

        if (Schema::hasTable('notification_deliveries')) {
            NotificationDelivery::where('notification_id', $notification->id)
                ->where('user_id', $request->user()->id)
                ->update(['read_at' => now()]);
        }
        if ($wasUnread) {
            AuditLog::record('bildirim', 'update', 'Bildirim okundu olarak işaretlendi: '.($notification->data['title'] ?? $id));
        }

        return redirect($notification->data['url'] ?? route('bildirim.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        if (Schema::hasTable('notification_deliveries')) {
            NotificationDelivery::where('user_id', $request->user()->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }
        AuditLog::record('bildirim', 'update', 'Tüm bildirimler okundu olarak işaretlendi');

        return back()->with('success', 'Tüm bildirimler okundu olarak işaretlendi.');
    }

    public function savePreferences(Request $request): RedirectResponse
    {
        NotificationRule::ensureDefaults();
        $rules = NotificationRule::all()->keyBy('category');
        $input = $request->input('prefs', []);

        foreach ($rules as $cat => $rule) {
            $row = $input[$cat] ?? [];
            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'category' => $cat],
                [
                    // Zorunlu güvenlik bildirimleri kullanıcı tarafından kapatılamaz!
                    'in_app_enabled' => $rule->is_mandatory ? true : ! empty($row['in_app']),
                    'email_enabled' => ! empty($row['email']),
                    'push_enabled' => ! empty($row['push']),
                ]
            );
        }

        AuditLog::record('bildirim', 'update', 'Kullanıcı bildirim tercihleri güncellendi');

        return redirect()->route('bildirim.index', ['sekme' => 'tercihler'])
            ->with('success', 'Bildirim tercihleriniz kaydedildi.');
    }

    public function saveRule(Request $request, NotificationRule $kural): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can('ayar.manage'), 403);

        $data = $request->validate([
            'days_csv' => ['required', 'string', 'max:100'],
            'overdue_repeat_days' => ['required', 'integer', 'min:1', 'max:30'],
            'notify_overdue' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $days = collect(explode(',', $data['days_csv']))
            ->map(fn ($d) => trim($d))
            ->filter(fn ($d) => is_numeric($d) && (int) $d >= 0)
            ->map(fn ($d) => (int) $d)
            ->unique()->sortDesc()->values()->all();

        $old = ['days_before_json' => $kural->days_before_json, 'is_active' => $kural->is_active];
        $kural->update([
            'days_before_json' => $days ?: [0],
            'overdue_repeat_days' => $data['overdue_repeat_days'],
            'notify_overdue' => $request->boolean('notify_overdue'),
            'is_active' => $kural->is_mandatory ? true : $request->boolean('is_active'),
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::record('bildirim', 'update', "Bildirim kuralı güncellendi: {$kural->label}", $kural, $old, ['days_before_json' => $kural->days_before_json, 'is_active' => $kural->is_active]);

        return redirect()->route('bildirim.index', ['sekme' => 'gecmis'])
            ->with('success', "“{$kural->label}” kuralı güncellendi.");
    }

    public function runNow(Request $request, CentralNotificationEngine $engine): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can('ayar.manage'), 403);
        $stats = $engine->run();
        Cache::put('notifications.generated', true, 300);

        return back()->with('success', "Bildirim motoru çalıştırıldı: {$stats['created']} yeni bildirim, {$stats['failed']} başarısız, {$stats['cancelled']} iptal.");
    }
}
