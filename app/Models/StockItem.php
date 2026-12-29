<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    use Auditable;

    public static string $auditModule = 'stok';

    protected $fillable = [
        'name',
        'code',
        'barcode',
        'category',
        'brand',
        'model',
        'description',
        'unit',
        'quantity',
        'min_stock',
        'max_stock',
        'supplier',
        'unit_price',
        'vat_rate',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'max_stock' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getTotalValueAttribute(): float
    {
        return round((float) $this->quantity * (float) $this->unit_price * (1 + ((float) $this->vat_rate / 100)), 2);
    }

    public function getIsCriticalAttribute(): bool
    {
        return (float) $this->min_stock > 0 && (float) $this->quantity <= (float) $this->min_stock;
    }

    public function levels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCritical($query)
    {
        return $query->where('min_stock', '>', 0)->whereColumn('quantity', '<=', 'min_stock');
    }

    public static function globalSearch(string $q): array
    {
        return static::query()
            ->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (self $item) => [
                'title' => $item->name,
                'subtitle' => "{$item->code} · ".number_format((float) $item->quantity, 2, ',', '.')." {$item->unit}",
                'url' => route('stok.show', $item),
            ])
            ->all();
    }

    public static function notificationAlerts(): array
    {
        $week = now()->format('o\WW');

        return static::active()
            ->critical()
            ->orderBy('quantity')
            ->get()
            ->map(fn (self $item) => [
                'key' => "stok-kritik-{$item->id}-{$week}",
                'title' => "Kritik stok: {$item->name}",
                'body' => "Mevcut miktar (".number_format((float) $item->quantity, 2, ',', '.')." {$item->unit}) minimum seviyenin (".number_format((float) $item->min_stock, 2, ',', '.')." {$item->unit}) altında.",
                'tone' => 'danger',
                'icon' => 'bi-exclamation-triangle',
                'url' => route('stok.show', $item),
                'permission' => 'stok.view',
            ])
            ->all();
    }
}
