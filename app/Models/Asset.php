<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Asset extends Model
{
    use Auditable;

    public static string $auditModule = 'demirbas';

    protected array $auditExclude = ['qr_token'];

    protected $fillable = [
        'asset_no',
        'name',
        'category',
        'brand',
        'model',
        'serial_number',
        'supplier',
        'purchase_date',
        'quantity',
        'unit_price',
        'price',
        'invoice_no',
        'invoice_path',
        'has_warranty',
        'warranty_start_date',
        'warranty_end_date',
        'warranty_months',
        'warranty_status',
        'location',
        'unit',
        'personnel_id',
        'status',
        'notes',
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_start_date' => 'date',
            'warranty_end_date' => 'date',
            'has_warranty' => 'boolean',
            'quantity' => 'integer',
            'warranty_months' => 'integer',
            'unit_price' => 'decimal:2',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Garanti durumunu dinamik hesaplar: bilinmiyor asla "yok" sayılmaz.
     */
    public function computeWarrantyStatus(): string
    {
        if ($this->has_warranty === false) {
            return 'yok';
        }
        if ($this->warranty_end_date !== null) {
            $today = now()->startOfDay();
            $end = $this->warranty_end_date->startOfDay();
            if ($end->lt($today)) {
                return 'suresi_dolmus';
            }
            if ($today->diffInDays($end) <= 30) {
                return 'yaklasiyor';
            }

            return 'aktif';
        }
        if ($this->has_warranty === true) {
            return 'aktif';
        }

        return 'bilinmiyor';
    }

    public static function warrantyStatusLabels(): array
    {
        return [
            'aktif' => 'Aktif Garanti',
            'yaklasiyor' => 'Garanti Bitiyor (≤30 gün)',
            'suresi_dolmus' => 'Garanti Süresi Dolmuş',
            'yok' => 'Garanti Yok',
            'bilinmiyor' => 'Bilinmiyor',
        ];
    }

    public function getWarrantyStatusLabelAttribute(): string
    {
        $st = $this->warranty_status ?: $this->computeWarrantyStatus();

        return self::warrantyStatusLabels()[$st] ?? 'Bilinmiyor';
    }

    protected static function booted(): void
    {
        static::creating(function (self $asset) {
            if (empty($asset->qr_token)) {
                $asset->qr_token = Str::random(32);
            }
        });
    }

    public static function statuses(): array
    {
        return [
            'aktif' => 'Aktif (Boşta)',
            'zimmetli' => 'Zimmetli',
            'bakimda' => 'Bakımda',
            'ariza' => 'Arızalı',
            'hurda' => 'Hurda',
        ];
    }

    public static function statusTones(): array
    {
        return [
            'aktif' => 'success',
            'zimmetli' => 'primary',
            'bakimda' => 'warning',
            'ariza' => 'danger',
            'hurda' => 'secondary',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::statusTones()[$this->status] ?? 'secondary';
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class)->orderByDesc('assigned_at')->orderByDesc('id');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('returned_at')->latestOfMany('assigned_at');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(AssetMaintenance::class)->orderByDesc('started_at')->orderByDesc('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::query()
            ->where(function ($w) use ($q) {
                $w->where('asset_no', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('serial_number', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (self $a) => [
                'title' => $a->name,
                'subtitle' => "{$a->asset_no} · {$a->status_label}".($a->location ? " · {$a->location}" : ''),
                'url' => route('demirbas.show', $a),
            ])
            ->all();
    }

    public static function notificationAlerts(): array
    {
        $today = now()->startOfDay();
        $limit = now()->addDays(30)->endOfDay();

        return static::query()
            ->where('status', '!=', 'hurda')
            ->whereNotNull('warranty_end_date')
            ->whereBetween('warranty_end_date', [$today, $limit])
            ->orderBy('warranty_end_date')
            ->get()
            ->map(function (self $a) use ($today) {
                $days = (int) $today->diffInDays($a->warranty_end_date->startOfDay(), false);

                return [
                    'key' => "demirbas-garanti-{$a->id}-{$a->warranty_end_date->format('Y-m-d')}",
                    'title' => "Garanti bitişi yaklaşıyor: {$a->name}",
                    'body' => "{$a->asset_no} numaralı demirbaşın garantisi {$a->warranty_end_date->format('d.m.Y')} tarihinde ({$days} gün sonra) sona eriyor.",
                    'tone' => $days <= 7 ? 'danger' : 'warning',
                    'icon' => 'bi-shield-exclamation',
                    'url' => route('demirbas.show', $a),
                    'permission' => 'demirbas.view',
                ];
            })
            ->all();
    }
}
