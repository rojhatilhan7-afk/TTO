<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonnelLeave extends Model
{
    use Auditable;

    public static string $auditModule = 'ik';

    protected $fillable = [
        'personnel_id', 'leave_type', 'start_date', 'end_date', 'days', 'reason',
        'status', 'approved_by', 'approved_at', 'rejection_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'approved_at' => 'datetime', 'days' => 'integer'];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
