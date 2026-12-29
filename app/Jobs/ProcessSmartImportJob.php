<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\Import\SmartImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ProcessSmartImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public int $batchId) {}

    public function handle(SmartImportService $service): void
    {
        $batch = ImportBatch::find($this->batchId);
        if (! $batch || ! $batch->confirmed_at) {
            return;
        }

        try {
            $service->processBatch($batch);
        } catch (\Throwable $e) {
            $batch->update([
                'status' => 'basarisiz',
                'last_error' => Str::limit($e->getMessage(), 500),
            ]);
            throw $e;
        }
    }
}
