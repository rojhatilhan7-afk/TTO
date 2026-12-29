<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudioDocumentVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'studio_document_id', 'version', 'title', 'body_html', 'page_settings_json', 'change_note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'page_settings_json' => 'array',
            'version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(StudioDocument::class, 'studio_document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
