<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportTemplate extends Model
{
    use Auditable;

    public static string $auditModule = 'aktarim';

    protected $fillable = ['name', 'target_module', 'mapping_json', 'created_by'];

    protected function casts(): array
    {
        return ['mapping_json' => 'array'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
