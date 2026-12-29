<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentOcrJob extends Model
{
    protected $fillable = [
        'document_id', 'status', 'extracted_text', 'detected_fields_json',
        'confidence_score', 'engine', 'error_message', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['detected_fields_json' => 'array', 'approved_at' => 'datetime', 'confidence_score' => 'integer'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
