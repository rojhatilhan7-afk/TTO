<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutiveAlert extends Model
{
    protected $fillable = [
        'alert_key', 'category', 'priority', 'source_type', 'source_id',
        'title', 'description', 'recommended_action', 'url',
        'responsible_user_id', 'status', 'closed_reason', 'closed_by', 'closed_at',
    ];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
