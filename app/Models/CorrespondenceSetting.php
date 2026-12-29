<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class CorrespondenceSetting extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected $fillable = [
        'incoming_prefix', 'outgoing_prefix', 'expected_prefix', 'official_outgoing_prefix',
        'include_year', 'sequence_padding',
        'last_incoming_seq', 'last_outgoing_seq', 'last_expected_seq', 'last_official_outgoing_seq',
        'reminder_days_before', 'reminder_interval_hours', 'stale_days',
        'e_signature_provider', 'kep_provider', 'uets_provider', 'numbering_note',
    ];

    protected function casts(): array
    {
        return ['include_year' => 'boolean'];
    }

    public static function current(): self
    {
        return static::first() ?? static::create([]);
    }
}
