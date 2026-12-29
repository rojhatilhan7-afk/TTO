<?php

namespace App\Services\Notifications;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Intern;
use App\Models\NotificationDelivery;
use App\Models\NotificationPreference;
use App\Models\NotificationRule;
use App\Models\OfficialCorrespondence;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoProjectWorkPackage;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\User;
use App\Notifications\AlertNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Merkezi Otomatik Bildirim ve Hatırlatma Motoru (Aşama 2.5).
 * Tüm modüllerdeki gerçek tarihleri tarar, kurallara göre tekilleştirilmiş (UNIQUE dedup_key)
 * ve RBAC + kullanıcı tercihleri kontrollü bildirimler üretir.
 */
class CentralNotificationEngine
{
    /** @return array{created: int, failed: int, cancelled: int} */
    public function run(?Carbon $asOf = null): array
    {
        if (! Schema::hasTable('notification_rules') || ! Schema::hasTable('notification_deliveries')) {
            return ['created' => 0, 'failed' => 0, 'cancelled' => 0];
        }

        NotificationRule::ensureDefaults();
        $today = ($asOf ? $asOf->copy() : Carbon::today())->startOfDay();

        $rules = NotificationRule::all()->keyBy('category');
        $users = User::with('role.permissions')->where('is_active', true)->get();
        $prefs = NotificationPreference::all()->groupBy('user_id');

        $stats = ['created' => 0, 'failed' => 0, 'cancelled' => 0];

        $stats['cancelled'] += $this->cancelObsoleteTrainingDeliveries();
        $this->processTrainings($rules->get('egitim'), $today, $users, $prefs, $stats);
        $this->processAssetWarranties($rules->get('garanti'), $today, $users, $prefs, $stats);
        $this->processCorrespondences($rules->get('yazisma'), $today, $users, $prefs, $stats);
        $this->processProjectsAndSupport($rules->get('proje'), $today, $users, $prefs, $stats);
        $this->processIpRecords($rules->get('fsmh'), $today, $users, $prefs, $stats);
        $this->processInterns($rules->get('stajyer'), $today, $users, $prefs, $stats);
        $this->processPendingDocuments($rules->get('belge_onay'), $today, $users, $prefs, $stats);

        return $stats;
    }

    /** İptal edilen veya tamamlanan eğitimlerin eski bildirimlerini iptal eder. */
    private function cancelObsoleteTrainingDeliveries(): int
    {
        if (! Schema::hasTable('tto_trainings')) {
            return 0;
        }
        $closedIds = TtoTraining::whereIn('status', ['tamamlandi', 'iptal'])->pluck('id');
        $cancelled = 0;
        if ($closedIds->isNotEmpty()) {
            $cancelled += NotificationDelivery::where('source_type', 'egitim')
                ->whereIn('source_id', $closedIds)
                ->whereIn('status', ['planlandi', 'gonderildi'])
                ->whereNull('read_at')
                ->update(['status' => 'iptal_edildi']);
        }

        // Tarihi değişen eğitimlerin eski scheduled_date kayıtlarını iptal et
        $active = TtoTraining::whereNotIn('status', ['tamamlandi', 'iptal'])->get(['id', 'start_date']);
        foreach ($active as $t) {
            if (! $t->start_date) {
                continue;
            }
            $cancelled += NotificationDelivery::where('source_type', 'egitim')
                ->where('source_id', $t->id)
                ->whereDate('scheduled_date', '!=', $t->start_date->toDateString())
                ->whereIn('status', ['planlandi', 'gonderildi'])
                ->whereNull('read_at')
                ->update(['status' => 'iptal_edildi']);
        }

        return $cancelled;
    }

    private function processTrainings(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active || ! Schema::hasTable('tto_trainings')) {
            return;
        }
        $daysBefore = array_map('intval', $rule->days_before_json ?? []);
        $trainings = TtoTraining::whereNotIn('status', ['tamamlandi', 'iptal'])->whereNotNull('start_date')->get();

        foreach ($trainings as $t) {
            $diff = (int) $today->diffInDays($t->start_date->copy()->startOfDay(), false);
            if ($diff < 0 || ! in_array($diff, $daysBefore, true)) {
                continue;
            }
            $timeStr = $t->start_time ? ' '.$t->start_time : '';
            $title = $diff === 0 ? 'Bugün Başlayan Eğitim' : 'Yaklaşan Eğitim';
            $body = $diff === 0
                ? "{$t->title} eğitimi bugün başlıyor. Tarih: {$t->start_date->format('d.m.Y')}{$timeStr}."
                : "{$t->title} eğitiminin başlamasına {$diff} gün kaldı. Eğitim tarihi: {$t->start_date->format('d.m.Y')}{$timeStr}.";

            $this->dispatchToEligibleUsers(
                category: 'egitim',
                rule: $rule,
                permission: 'egitim.view',
                sourceType: 'egitim',
                sourceId: $t->id,
                reminderType: $diff === 0 ? 'due_today' : "before_{$diff}d",
                scheduledDate: $t->start_date->toDateString(),
                priority: $diff <= 3 ? 'yuksek' : 'normal',
                title: $title,
                body: $body,
                url: route('egitim.show', $t),
                icon: 'bi-mortarboard',
                tone: $diff <= 3 ? 'warning' : 'info',
                users: $users,
                prefs: $prefs,
                stats: $stats,
            );
        }
    }

    private function processAssetWarranties(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active || ! Schema::hasTable('assets')) {
            return;
        }
        $daysBefore = array_map('intval', $rule->days_before_json ?? []);

        // Garanti bilgisi olmayan (warranty_end_date null veya has_warranty === false) ürünlere ASLA uyarı üretme!
        $assets = Asset::where('status', '!=', 'hurda')
            ->whereNotNull('warranty_end_date')
            ->where(fn ($q) => $q->whereNull('has_warranty')->orWhere('has_warranty', true))
            ->get();

        foreach ($assets as $a) {
            $diff = (int) $today->diffInDays($a->warranty_end_date->copy()->startOfDay(), false);

            if ($diff >= 0 && in_array($diff, $daysBefore, true)) {
                $title = $diff === 0 ? 'Garanti Süresi Bugün Bitiyor' : 'Garanti Süresi Yaklaşıyor';
                $body = "{$a->name} ({$a->asset_no}".($a->serial_number ? " / Seri: {$a->serial_number}" : '').") demirbaşının garanti süresi ".($diff === 0 ? 'bugün sona eriyor' : "{$diff} gün sonra sona erecek").". Garanti bitiş tarihi: {$a->warranty_end_date->format('d.m.Y')}.";

                $this->dispatchToEligibleUsers(
                    category: 'garanti',
                    rule: $rule,
                    permission: 'demirbas.view',
                    sourceType: 'demirbas',
                    sourceId: $a->id,
                    reminderType: $diff === 0 ? 'due_today' : "before_{$diff}d",
                    scheduledDate: $a->warranty_end_date->toDateString(),
                    priority: $diff <= 7 ? 'kritik' : ($diff <= 30 ? 'yuksek' : 'normal'),
                    title: $title,
                    body: $body,
                    url: route('demirbas.show', $a),
                    icon: 'bi-shield-exclamation',
                    tone: $diff <= 7 ? 'danger' : 'warning',
                    users: $users,
                    prefs: $prefs,
                    stats: $stats,
                );
            } elseif ($diff < 0 && $rule->notify_overdue) {
                $overdueDays = abs($diff);
                $repeat = max(1, (int) $rule->overdue_repeat_days);
                if ($overdueDays === 1 || $overdueDays % $repeat === 0) {
                    $this->dispatchToEligibleUsers(
                        category: 'garanti',
                        rule: $rule,
                        permission: 'demirbas.view',
                        sourceType: 'demirbas',
                        sourceId: $a->id,
                        reminderType: 'overdue_'.$today->toDateString(),
                        scheduledDate: $today->toDateString(),
                        priority: 'kritik',
                        title: 'Garanti Süresi Doldu',
                        body: "{$a->name} ({$a->asset_no}) demirbaşının garanti süresi {$overdueDays} gün önce dolmuştur ({$a->warranty_end_date->format('d.m.Y')}).",
                        url: route('demirbas.show', $a),
                        icon: 'bi-shield-x',
                        tone: 'danger',
                        users: $users,
                        prefs: $prefs,
                        stats: $stats,
                    );
                }
            }
        }
    }

    private function processCorrespondences(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active || ! Schema::hasTable('official_correspondences')) {
            return;
        }
        $daysBefore = array_map('intval', $rule->days_before_json ?? []);
        $items = OfficialCorrespondence::whereNotIn('status', ['sonuclandirildi', 'iptal_edildi'])
            ->whereNotNull('due_date')->get();

        foreach ($items as $c) {
            $diff = (int) $today->diffInDays($c->due_date->copy()->startOfDay(), false);
            $url = route($c->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $c);

            if ($diff >= 0 && in_array($diff, $daysBefore, true)) {
                $this->dispatchToEligibleUsers(
                    category: 'yazisma',
                    rule: $rule,
                    permission: 'correspondence.view',
                    sourceType: 'yazisma',
                    sourceId: $c->id,
                    reminderType: $diff === 0 ? 'due_today' : "before_{$diff}d",
                    scheduledDate: $c->due_date->toDateString(),
                    priority: $diff <= 1 ? 'kritik' : 'yuksek',
                    title: $diff === 0 ? 'Yazışma Son Günü' : 'Yaklaşan Yazışma Son Tarihi',
                    body: "{$c->tracking_no} · {$c->subject} ({$c->institution}) için son cevap tarihine {$diff} gün kaldı ({$c->due_date->format('d.m.Y')}).",
                    url: $url,
                    icon: 'bi-envelope-exclamation',
                    tone: $diff <= 1 ? 'danger' : 'warning',
                    users: $users,
                    prefs: $prefs,
                    stats: $stats,
                );
            } elseif ($diff < 0 && $rule->notify_overdue) {
                $overdueDays = abs($diff);
                $repeat = max(1, (int) $rule->overdue_repeat_days);
                if ($overdueDays === 1 || $overdueDays % $repeat === 0) {
                    $this->dispatchToEligibleUsers(
                        category: 'yazisma',
                        rule: $rule,
                        permission: 'correspondence.view',
                        sourceType: 'yazisma',
                        sourceId: $c->id,
                        reminderType: 'overdue_'.$today->toDateString(),
                        scheduledDate: $today->toDateString(),
                        priority: 'kritik',
                        title: 'Geciken Resmî Yazışma',
                        body: "{$c->tracking_no} · {$c->subject} yazışması {$overdueDays} gün gecikmiştir (Son tarih: {$c->due_date->format('d.m.Y')}).",
                        url: $url,
                        icon: 'bi-exclamation-octagon',
                        tone: 'danger',
                        users: $users,
                        prefs: $prefs,
                        stats: $stats,
                    );
                }
            }
        }
    }

    private function processProjectsAndSupport(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active) {
            return;
        }
        $daysBefore = array_map('intval', $rule->days_before_json ?? []);

        if (Schema::hasTable('tto_projects')) {
            foreach (TtoProject::whereNotIn('status', ['tamamlandi', 'reddedildi', 'iptal'])->whereNotNull('end_date')->get() as $p) {
                $diff = (int) $today->diffInDays($p->end_date->copy()->startOfDay(), false);
                if (($diff >= 0 && in_array($diff, $daysBefore, true)) || ($diff < 0 && $rule->notify_overdue)) {
                    $this->dispatchToEligibleUsers(
                        category: 'proje',
                        rule: $rule,
                        permission: 'proje.view',
                        sourceType: 'proje',
                        sourceId: $p->id,
                        reminderType: $diff < 0 ? 'overdue_'.$today->toDateString() : ($diff === 0 ? 'due_today' : "before_{$diff}d"),
                        scheduledDate: $diff < 0 ? $today->toDateString() : $p->end_date->toDateString(),
                        priority: $diff <= 3 ? 'kritik' : 'yuksek',
                        title: $diff < 0 ? 'Süresi Geçen Proje' : 'Yaklaşan Proje Teslim Tarihi',
                        body: $diff < 0
                            ? "{$p->project_no} · {$p->title} projesinin bitiş tarihi ".abs($diff)." gün geçmiştir ({$p->end_date->format('d.m.Y')})."
                            : "{$p->project_no} · {$p->title} projesinin bitiş tarihine {$diff} gün kaldı ({$p->end_date->format('d.m.Y')}).",
                        url: route('proje.show', $p),
                        icon: 'bi-kanban',
                        tone: $diff <= 0 ? 'danger' : 'warning',
                        users: $users,
                        prefs: $prefs,
                        stats: $stats,
                    );
                }
            }
        }

        if (Schema::hasTable('tto_collaborations')) {
            foreach (TtoCollaboration::whereNotIn('status', ['tamamlandi', 'iptal'])->whereNotNull('end_date')->get() as $c) {
                $diff = (int) $today->diffInDays($c->end_date->copy()->startOfDay(), false);
                if ($diff >= 0 && in_array($diff, $daysBefore, true)) {
                    $this->dispatchToEligibleUsers(
                        category: 'proje',
                        rule: $rule,
                        permission: 'usi.view',
                        sourceType: 'usi',
                        sourceId: $c->id,
                        reminderType: $diff === 0 ? 'due_today' : "before_{$diff}d",
                        scheduledDate: $c->end_date->toDateString(),
                        priority: $diff <= 7 ? 'yuksek' : 'normal',
                        title: 'Yaklaşan ÜSİ Bitiş Tarihi',
                        body: "{$c->code} · {$c->title} iş birliği/protokol bitiş tarihine {$diff} gün kaldı ({$c->end_date->format('d.m.Y')}).",
                        url: route('usi.show', $c),
                        icon: 'bi-buildings',
                        tone: 'warning',
                        users: $users,
                        prefs: $prefs,
                        stats: $stats,
                    );
                }
            }
        }

        if (Schema::hasTable('tto_support_requests')) {
            foreach (TtoSupportRequest::whereNotIn('status', ['tamamlandi', 'reddedildi'])->whereNotNull('due_date')->get() as $s) {
                $diff = (int) $today->diffInDays($s->due_date->copy()->startOfDay(), false);
                if ($diff >= 0 && in_array($diff, $daysBefore, true)) {
                    $this->dispatchToEligibleUsers(
                        category: 'proje',
                        rule: $rule,
                        permission: 'destek.view',
                        sourceType: 'destek',
                        sourceId: $s->id,
                        reminderType: $diff === 0 ? 'due_today' : "before_{$diff}d",
                        scheduledDate: $s->due_date->toDateString(),
                        priority: $diff <= 3 ? 'yuksek' : 'normal',
                        title: 'Yaklaşan Destek Talebi Son Tarihi',
                        body: "{$s->request_no} · {$s->title} destek talebi son tarihine {$diff} gün kaldı ({$s->due_date->format('d.m.Y')}).",
                        url: route('destek.show', $s),
                        icon: 'bi-headset',
                        tone: 'warning',
                        users: $users,
                        prefs: $prefs,
                        stats: $stats,
                    );
                }
            }
        }
    }

    private function processIpRecords(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active || ! Schema::hasTable('tto_ip_records')) {
            return;
        }
        $daysBefore = array_map('intval', $rule->days_before_json ?? []);
        foreach (TtoIpRecord::whereNotIn('status', ['tescil_edildi', 'reddedildi', 'iptal'])->whereNotNull('deadline_date')->get() as $ip) {
            $diff = (int) $today->diffInDays($ip->deadline_date->copy()->startOfDay(), false);
            if ($diff >= 0 && in_array($diff, $daysBefore, true)) {
                $this->dispatchToEligibleUsers(
                    category: 'fsmh',
                    rule: $rule,
                    permission: 'fsmh.view',
                    sourceType: 'fsmh',
                    sourceId: $ip->id,
                    reminderType: $diff === 0 ? 'due_today' : "before_{$diff}d",
                    scheduledDate: $ip->deadline_date->toDateString(),
                    priority: $diff <= 7 ? 'kritik' : 'yuksek',
                    title: 'FSMH Resmî Son Tarih Yaklaşıyor',
                    body: "{$ip->record_no} · {$ip->title} kaydının son tarihine {$diff} gün kaldı ({$ip->deadline_date->format('d.m.Y')}).",
                    url: route('fsmh.show', $ip),
                    icon: 'bi-lightbulb',
                    tone: $diff <= 7 ? 'danger' : 'warning',
                    users: $users,
                    prefs: $prefs,
                    stats: $stats,
                );
            }
        }
    }

    private function processInterns(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active || ! Schema::hasTable('interns')) {
            return;
        }
        $daysBefore = array_map('intval', $rule->days_before_json ?? []);
        foreach (Intern::whereNotIn('status', ['reddedildi', 'tamamlandi', 'ayrildi'])->whereNotNull('end_date')->get() as $i) {
            $diff = (int) $today->diffInDays($i->end_date->copy()->startOfDay(), false);
            if ($diff >= 0 && in_array($diff, $daysBefore, true)) {
                $this->dispatchToEligibleUsers(
                    category: 'stajyer',
                    rule: $rule,
                    permission: 'stajyer.view',
                    sourceType: 'stajyer',
                    sourceId: $i->id,
                    reminderType: "end_before_{$diff}d",
                    scheduledDate: $i->end_date->toDateString(),
                    priority: 'normal',
                    title: 'Yaklaşan Staj Bitiş Tarihi',
                    body: "{$i->full_name} staj bitiş tarihine {$diff} gün kaldı ({$i->end_date->format('d.m.Y')}).",
                    url: route('stajyer.show', $i),
                    icon: 'bi-person-workspace',
                    tone: 'info',
                    users: $users,
                    prefs: $prefs,
                    stats: $stats,
                );
            }
        }
    }

    private function processPendingDocuments(?NotificationRule $rule, Carbon $today, $users, $prefs, array &$stats): void
    {
        if (! $rule || ! $rule->is_active || ! Schema::hasTable('documents')) {
            return;
        }
        $pending = Document::where('approval_status', 'onay_bekliyor')
            ->where('created_at', '<=', $today->copy()->subDay())
            ->limit(25)->get();

        foreach ($pending as $doc) {
            $this->dispatchToEligibleUsers(
                category: 'belge_onay',
                rule: $rule,
                permission: 'dosya.approve',
                sourceType: 'belge',
                sourceId: $doc->id,
                reminderType: 'pending_'.$today->toDateString(),
                scheduledDate: $today->toDateString(),
                priority: 'yuksek',
                title: 'Onay Bekleyen Belge',
                body: "{$doc->name} belgesi 24 saatten uzun süredir yönetici onayı bekliyor.",
                url: route('dosya.onay.index'),
                icon: 'bi-file-earmark-check',
                tone: 'warning',
                users: $users,
                prefs: $prefs,
                stats: $stats,
            );
        }
    }

    private function dispatchToEligibleUsers(
        string $category,
        NotificationRule $rule,
        string $permission,
        string $sourceType,
        int $sourceId,
        string $reminderType,
        string $scheduledDate,
        string $priority,
        string $title,
        string $body,
        string $url,
        string $icon,
        string $tone,
        $users,
        $prefs,
        array &$stats,
    ): void {
        foreach ($users as $user) {
            if (! $user->hasPermission($permission)) {
                continue;
            }

            $userPref = $prefs->get($user->id)?->firstWhere('category', $category);
            $inAppOn = $rule->is_mandatory ? true : ($userPref ? (bool) $userPref->in_app_enabled : true);
            $emailOn = $userPref ? (bool) $userPref->email_enabled : false;

            if ($inAppOn) {
                $dedupKey = "{$user->id}:{$sourceType}:{$sourceId}:{$reminderType}:{$scheduledDate}:in_app";
                $delivery = $this->createDeduplicatedDelivery($dedupKey, [
                    'user_id' => $user->id,
                    'category' => $category,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'reminder_type' => $reminderType,
                    'scheduled_date' => $scheduledDate,
                    'channel' => 'in_app',
                    'priority' => $priority,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'status' => 'gonderildi',
                    'sent_at' => now(),
                ]);

                if ($delivery) {
                    $notification = new AlertNotification([
                        'key' => $dedupKey,
                        'title' => $title,
                        'body' => $body,
                        'tone' => $tone,
                        'icon' => $icon,
                        'url' => $url,
                        'permission' => $permission,
                        'category' => $category,
                        'priority' => $priority,
                        'delivery_id' => $delivery->id,
                    ]);
                    $user->notify($notification);
                    $latestDbNotif = $user->notifications()->latest()->first();
                    if ($latestDbNotif) {
                        $delivery->update(['notification_id' => $latestDbNotif->id]);
                    }
                    $stats['created']++;
                }
            }

            if ($emailOn) {
                $emailKey = "{$user->id}:{$sourceType}:{$sourceId}:{$reminderType}:{$scheduledDate}:email";
                $smtpReady = config('mail.default') === 'smtp' && ! empty(config('mail.mailers.smtp.host'));
                $delivery = $this->createDeduplicatedDelivery($emailKey, [
                    'user_id' => $user->id,
                    'category' => $category,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'reminder_type' => $reminderType,
                    'scheduled_date' => $scheduledDate,
                    'channel' => 'email',
                    'priority' => $priority,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'status' => $smtpReady ? 'planlandi' : 'basarisiz',
                    'error_message' => $smtpReady ? null : 'SMTP sunucusu yapılandırılmadığı için e-posta gönderilemedi.',
                ]);

                if ($delivery && $smtpReady) {
                    try {
                        Mail::raw($body."\n\nPanel bağlantısı: ".$url, function ($m) use ($user, $title) {
                            $m->to($user->email)->subject('[TTO Management] '.$title);
                        });
                        $delivery->update(['status' => 'gonderildi', 'sent_at' => now()]);
                        $stats['created']++;
                    } catch (\Throwable $e) {
                        $delivery->update(['status' => 'basarisiz', 'error_message' => $e->getMessage()]);
                        $stats['failed']++;
                    }
                } elseif ($delivery && ! $smtpReady) {
                    $stats['failed']++;
                }
            }
        }
    }

    private function createDeduplicatedDelivery(string $dedupKey, array $attrs): ?NotificationDelivery
    {
        if (NotificationDelivery::where('dedup_key', $dedupKey)->exists()) {
            return null;
        }
        try {
            return NotificationDelivery::create(array_merge(['dedup_key' => $dedupKey], $attrs));
        } catch (QueryException) {
            // Eşzamanlı scheduler yarış durumunda UNIQUE constraint çift bildirimi engeller
            return null;
        }
    }
}
