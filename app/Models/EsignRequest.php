<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EsignRequest extends Model
{
    use Auditable;

    public static string $auditModule = 'eimza';

    protected $fillable = [
        'request_no', 'document_id', 'studio_document_id', 'provider',
        'document_hash', 'signers_json', 'status', 'verification_note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['signers_json' => 'array'];
    }

    public function studioDocument(): BelongsTo
    {
        return $this->belongsTo(StudioDocument::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
