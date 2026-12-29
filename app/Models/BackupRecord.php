<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRecord extends Model
{
    use Auditable;

    public static string $auditModule = 'yedekleme';

    protected $fillable = [
        'backup_code', 'type', 'file_path', 'file_size', 'sha256_hash',
        'status', 'verified_at', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'file_size' => 'integer'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
