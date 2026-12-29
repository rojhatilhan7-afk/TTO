<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    protected $fillable = [
        'dedup_key', 'user_id', 'category', 'source_type', 'source_id', 'reminder_type',
        'scheduled_date', 'channel', 'priority', 'title', 'body', 'url',
        'status', 'error_message', 'notification_id', 'sent_at', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function priorityTones(): array
    {
        return [
            'dusuk' => 'secondary',
            'normal' => 'primary',
            'yuksek' => 'warning',
            'kritik' => 'danger',
        ];
    }
}
