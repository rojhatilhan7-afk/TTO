<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntityLink extends Model
{
    protected $fillable = [
        'source_type', 'source_id', 'target_type', 'target_id',
        'relation_type', 'confidence', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return ['confidence' => 'integer'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
