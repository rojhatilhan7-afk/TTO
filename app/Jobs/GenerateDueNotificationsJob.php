<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Services\Notifications\CentralNotificationEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateDueNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(CentralNotificationEngine $engine): void
    {
        $stats = $engine->run();
        Log::info('CentralNotificationEngine executed', $stats);

        if ($stats['created'] > 0 || $stats['failed'] > 0) {
            AuditLog::record(
                'bildirim',
                'create',
                "Otomatik bildirim motoru çalıştı: {$stats['created']} gönderildi, {$stats['failed']} başarısız, {$stats['cancelled']} iptal edildi."
            );
        }
    }
}
