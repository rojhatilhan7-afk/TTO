<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrespondenceReminder extends Model
{
    public $timestamps = false;

    protected $fillable = ['dedup_key', 'trackable_type', 'trackable_id', 'reminder_type', 'user_id', 'sent_at', 'next_remind_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'next_remind_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
