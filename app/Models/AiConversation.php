<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiConversation extends Model
{
    protected $fillable = [
        'user_id', 'title', 'provider', 'model', 'prompt_tokens', 'completion_tokens',
        'messages_json', 'pending_action_json', 'action_status',
    ];

    protected function casts(): array
    {
        return [
            'messages_json' => 'array',
            'pending_action_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
