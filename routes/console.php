<?php

use App\Jobs\CheckCorrespondenceDeadlinesJob;
use App\Jobs\GenerateDueNotificationsJob;
use App\Jobs\SyncEmailAccountJob;
use App\Models\EmailAccount;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Saatlik gecikme ve yaklaşan son tarih hatırlatmaları (tekilleştirilmiş)
Schedule::job(new CheckCorrespondenceDeadlinesJob())->hourly()->withoutOverlapping();

// Merkezi otomatik tarih/garanti/eğitim/proje bildirim motoru (15 dakikada bir)
Schedule::job(new GenerateDueNotificationsJob())->everyFifteenMinutes()->withoutOverlapping();

// Aktif e-posta hesapları için periyodik senkronizasyon
Schedule::call(function () {
    if (! Schema::hasTable('email_accounts')) {
        return;
    }
    EmailAccount::where('is_active', true)->each(function (EmailAccount $account) {
        if (! $account->hasCredentialsConfigured()) {
            return;
        }
        $due = ! $account->last_synced_at
            || $account->last_synced_at->addMinutes(max(5, (int) $account->sync_interval_minutes))->isPast();
        if ($due) {
            SyncEmailAccountJob::dispatch($account->id);
        }
    });
})->everyFiveMinutes()->name('correspondence-email-sync')->withoutOverlapping();
