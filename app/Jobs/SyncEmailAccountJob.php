<?php

namespace App\Jobs;

use App\Models\EmailAccount;
use App\Services\Correspondence\EmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncEmailAccountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $accountId) {}

    public function handle(EmailService $emailService): void
    {
        $account = EmailAccount::find($this->accountId);
        if (! $account || ! $account->is_active) {
            return;
        }

        $emailService->syncAccount($account);
    }
}
