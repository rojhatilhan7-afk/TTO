<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenance extends Model
{
    protected $fillable = [
        'asset_id',
        'type',
        'started_at',
        'completed_at',
        'cost',
        'vendor',
        'description',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'completed_at' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public static function types(): array
    {
        return [
            'bakim' => 'Bakım',
            'onarim' => 'Onarım',
        ];
    }

    public static function statuses(): array
    {
        return [
            'planli' => 'Planlı',
            'devam' => 'Devam Ediyor',
            'tamamlandi' => 'Tamamlandı',
        ];
    }

    public static function statusTones(): array
    {
        return [
            'planli' => 'info',
            'devam' => 'warning',
            'tamamlandi' => 'success',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::types()[$this->type] ?? ucfirst($this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::statusTones()[$this->status] ?? 'secondary';
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
