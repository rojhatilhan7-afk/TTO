<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class DataRecord extends Model
{
    use Auditable;

    public static string $auditModule = 'veri';

    protected $fillable = [
        'data_category_id', 'title', 'data', 'status', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DataCategory::class, 'data_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';
        $driver = DB::connection()->getDriverName();
        $jsonCast = $driver === 'sqlite' ? 'CAST(data AS TEXT)' : 'CAST(data AS CHAR)';

        return $query->where(function (Builder $q) use ($like, $jsonCast) {
            $q->where('title', 'like', $like)
                ->orWhereRaw("{$jsonCast} LIKE ?", [$like]);
        });
    }

    public static function globalSearch(string $q): array
    {
        return static::query()
            ->with('category')
            ->search($q)
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (self $r) => [
                'title' => $r->title,
                'subtitle' => ($r->category?->name ?? 'Veri').' · '.($r->status === 'arsiv' ? 'Arşiv' : 'Aktif'),
                'url' => route('veri.kayit.show', $r),
            ])
            ->all();
    }
}
