<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceReservation extends Model
{
    use Auditable;

    public static string $auditModule = 'takvim';

    protected $fillable = [
        'resource_type', 'resource_name', 'requested_by', 'start_at', 'end_at',
        'purpose', 'participants_count', 'resource_capacity', 'vehicle_plate',
        'related_type', 'related_id', 'status', 'approved_by', 'approved_at', 'notes', 'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'approved_at' => 'datetime',
            'participants_count' => 'integer',
            'resource_capacity' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
