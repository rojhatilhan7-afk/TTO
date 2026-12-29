<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

class CorrespondenceStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['trackable_type', 'trackable_id', 'from_status', 'to_status', 'note', 'changed_by'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function trackable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function log(Model $model, ?string $from, string $to, ?string $note = null, ?int $userId = null): self
    {
        return $model->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $userId ?? Auth::id(),
        ]);
    }
}
