<?php

namespace App\Services\Correspondence;

use App\Models\CorrespondenceReminder;
use App\Models\CorrespondenceSetting;
use App\Models\Email;
use App\Models\InvitationRecipient;
use App\Models\OfficialCorrespondence;
use App\Models\User;
use App\Notifications\AlertNotification;
use Illuminate\Support\Carbon;

/**
 * Geciken yazışmalar, yaklaşan son tarihler, cevapsız davetler, başarısız e-postalar ve atanmamış gelen e-postalar
 * için tekilleştirilmiş (correspondence_reminders) hatırlatma bildirimleri üretir.
 */
class CorrespondenceReminderService
{
    public function run(): int
    {
        $settings = CorrespondenceSetting::current();
        $today = Carbon::today();
        $daysBefore = max(1, (int) $settings->reminder_days_before);
        $intervalHours = max(1, (int) $settings->reminder_interval_hours);

        $users = User::with('role.permissions')->where('is_active', true)->get()
            ->filter(fn (User $u) => $u->hasPermission('correspondence.view'));

        if ($users->isEmpty()) {
            return 0;
        }

        $created = 0;

        // 1. Son tarihi geçmiş resmî yazılar
        foreach (OfficialCorrespondence::overdue()->get() as $item) {
            $days = $item->overdue_days;
            $created += $this->dispatchToEligibleUsers(
                users: $users,
                trackableType: 'resmi_yazi',
                trackableId: $item->id,
                reminderType: 'overdue',
                dedupSuffix: $today->format('Y-m-d'),
                intervalHours: $intervalHours,
                isPrivate: $item->is_private,
                payload: [
                    'key' => "corr-overdue-{$item->id}-{$today->format('Y-m-d')}",
                    'title' => "Gecikmiş yazışma ({$days} gün): {$item->tracking_no}",
                    'body' => "{$item->institution} · {$item->subject}",
                    'tone' => 'danger',
                    'icon' => 'bi-exclamation-octagon',
                    'url' => route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item),
                    'permission' => 'correspondence.view',
                ]
            );
        }

        // 2. Son tarihi yaklaşan resmî yazılar
        $approaching = OfficialCorrespondence::whereNotNull('due_date')
            ->whereBetween('due_date', [$today, $today->copy()->addDays($daysBefore)])
            ->whereNotIn('status', ['sonuclandirildi', 'iptal_edildi', 'cevap_alindi', 'cevaplandi'])
            ->get();

        foreach ($approaching as $item) {
            $created += $this->dispatchToEligibleUsers(
                users: $users,
                trackableType: 'resmi_yazi',
                trackableId: $item->id,
                reminderType: 'approaching',
                dedupSuffix: $item->due_date->format('Y-m-d'),
                intervalHours: $intervalHours,
                isPrivate: $item->is_private,
                payload: [
                    'key' => "corr-approaching-{$item->id}-{$item->due_date->format('Y-m-d')}",
                    'title' => "Son tarih yaklaşıyor ({$item->due_date->format('d.m.Y')}): {$item->tracking_no}",
                    'body' => "{$item->institution} · {$item->subject}",
                    'tone' => 'warning',
                    'icon' => 'bi-clock-history',
                    'url' => route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item),
                    'permission' => 'correspondence.view',
                ]
            );
        }

        // 3. Gönderim hatası yaşayan e-postalar
        foreach (Email::where('direction', 'outgoing')->where('status', 'basarisiz')->get() as $email) {
            $created += $this->dispatchToEligibleUsers(
                users: $users,
                trackableType: 'email',
                trackableId: $email->id,
                reminderType: 'failed_email',
                dedupSuffix: $today->format('Y-m-d'),
                intervalHours: $intervalHours,
                isPrivate: $email->is_private,
                payload: [
                    'key' => "corr-failed-email-{$email->id}-{$today->format('Y-m-d')}",
                    'title' => "E-posta gönderim hatası: {$email->subject}",
                    'body' => $email->last_error ?: 'Gönderim başarısız oldu.',
                    'tone' => 'danger',
                    'icon' => 'bi-envelope-exclamation',
                    'url' => route('yazisma.eposta.show', $email),
                    'permission' => 'correspondence.view',
                ]
            );
        }

        // 4. Cevap alınmamış davetler (gönderimden >= 3 gün geçmiş)
        $unansweredInvites = InvitationRecipient::with('letter')
            ->whereIn('status', ['gonderildi', 'teslim_edildi', 'katilim_bekleniyor'])
            ->whereNotNull('sent_at')
            ->where('sent_at', '<=', now()->subDays(3))
            ->get();

        foreach ($unansweredInvites as $recipient) {
            $created += $this->dispatchToEligibleUsers(
                users: $users,
                trackableType: 'davetli',
                trackableId: $recipient->id,
                reminderType: 'invitation_no_reply',
                dedupSuffix: $today->format('o\WW'),
                intervalHours: $intervalHours,
                isPrivate: false,
                payload: [
                    'key' => "corr-invite-noreply-{$recipient->id}-{$today->format('o\WW')}",
                    'title' => "Davete cevap alınmadı: {$recipient->full_name}",
                    'body' => $recipient->letter?->event_name ?? 'Davet Mektubu',
                    'tone' => 'info',
                    'icon' => 'bi-envelope-open',
                    'url' => route('yazisma.davet.show', $recipient->invitation_letter_id),
                    'permission' => 'correspondence.view',
                ]
            );
        }

        return $created;
    }

    private function dispatchToEligibleUsers(
        $users,
        string $trackableType,
        int $trackableId,
        string $reminderType,
        string $dedupSuffix,
        int $intervalHours,
        bool $isPrivate,
        array $payload,
    ): int {
        $count = 0;

        foreach ($users as $user) {
            if ($isPrivate && ! $user->hasPermission('correspondence.private.view')) {
                continue;
            }
            $dedupKey = "{$reminderType}:{$trackableType}:{$trackableId}:u{$user->id}:{$dedupSuffix}";
            if (CorrespondenceReminder::where('dedup_key', $dedupKey)->exists()) {
                continue;
            }

            CorrespondenceReminder::create([
                'dedup_key' => $dedupKey,
                'trackable_type' => $trackableType,
                'trackable_id' => $trackableId,
                'reminder_type' => $reminderType,
                'user_id' => $user->id,
                'sent_at' => now(),
                'next_remind_at' => now()->addHours($intervalHours),
            ]);

            $user->notify(new AlertNotification($payload));
            $count++;
        }

        return $count;
    }
}
