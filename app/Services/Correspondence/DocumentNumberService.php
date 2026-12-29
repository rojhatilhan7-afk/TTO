<?php

namespace App\Services\Correspondence;

use App\Models\CorrespondenceSetting;
use App\Models\DocumentRegister;
use App\Models\OfficialCorrespondence;
use Illuminate\Support\Facades\DB;

/**
 * Kurumun yapılandırdığı numaralandırma kurallarına göre çakışmasız (transaction + lockForUpdate) numara üretir.
 */
class DocumentNumberService
{
    public function nextForRegister(string $direction): string
    {
        return DB::transaction(function () use ($direction) {
            $settings = CorrespondenceSetting::lockForUpdate()->first();
            if (! $settings) {
                $settings = CorrespondenceSetting::create([]);
                $settings = CorrespondenceSetting::whereKey($settings->id)->lockForUpdate()->first();
            }

            $column = $direction === 'incoming' ? 'last_incoming_seq' : 'last_outgoing_seq';
            $prefix = $direction === 'incoming' ? $settings->incoming_prefix : $settings->outgoing_prefix;

            do {
                $seq = $settings->{$column} + 1;
                $settings->{$column} = $seq;
                $code = $this->format($prefix, $seq, $settings->include_year, $settings->sequence_padding);
            } while (DocumentRegister::where('register_no', $code)->exists());

            $settings->save();

            return $code;
        });
    }

    public function nextForOfficial(string $direction): string
    {
        return DB::transaction(function () use ($direction) {
            $settings = CorrespondenceSetting::lockForUpdate()->first();
            if (! $settings) {
                $settings = CorrespondenceSetting::create([]);
                $settings = CorrespondenceSetting::whereKey($settings->id)->lockForUpdate()->first();
            }

            $column = $direction === 'expected' ? 'last_expected_seq' : 'last_official_outgoing_seq';
            $prefix = $direction === 'expected' ? $settings->expected_prefix : $settings->official_outgoing_prefix;

            do {
                $seq = $settings->{$column} + 1;
                $settings->{$column} = $seq;
                $code = $this->format($prefix, $seq, $settings->include_year, $settings->sequence_padding);
            } while (OfficialCorrespondence::where('tracking_no', $code)->exists());

            $settings->save();

            return $code;
        });
    }

    private function format(string $prefix, int $seq, bool $includeYear, int $padding): string
    {
        $parts = [strtoupper(trim($prefix))];
        if ($includeYear) {
            $parts[] = now()->format('Y');
        }
        $parts[] = str_pad((string) $seq, max(3, min(8, $padding)), '0', STR_PAD_LEFT);

        return implode('-', $parts);
    }
}
