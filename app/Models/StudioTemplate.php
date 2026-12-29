<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudioTemplate extends Model
{
    use Auditable;

    public static string $auditModule = 'studyo';

    protected $fillable = [
        'name', 'slug', 'doc_type', 'description', 'body_html',
        'page_settings_json', 'placeholders_json', 'is_system', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'page_settings_json' => 'array',
            'placeholders_json' => 'array',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
