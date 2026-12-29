<?php

namespace App\Jobs;

use App\Models\Email;
use App\Services\Correspondence\EmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCorrespondenceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public function __construct(public int $emailId) {}

    public function handle(EmailService $emailService): void
    {
        $email = Email::find($this->emailId);
        if (! $email || $email->status === 'gonderildi') {
            return;
        }

        $emailService->processSend($email);
    }
}
