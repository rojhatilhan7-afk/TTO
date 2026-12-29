<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Değiştirilemez stok hareket kaydı. Güncelleme ve silme engellenir.
 */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'stock_item_id',
        'warehouse_id',
        'to_warehouse_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'unit_price',
        'reference',
        'note',
        'user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'quantity_before' => 'decimal:2',
            'quantity_after' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public static function types(): array
    {
        return [
            'giris' => 'Giriş',
            'cikis' => 'Çıkış',
            'transfer' => 'Transfer',
            'sayim' => 'Sayım',
            'duzeltme' => 'Düzeltme',
        ];
    }

    public static function typeTones(): array
    {
        return [
            'giris' => 'success',
            'cikis' => 'danger',
            'transfer' => 'info',
            'sayim' => 'warning',
            'duzeltme' => 'secondary',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::types()[$this->type] ?? ucfirst($this->type);
    }

    public function getTypeToneAttribute(): string
    {
        return self::typeTones()[$this->type] ?? 'secondary';
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
