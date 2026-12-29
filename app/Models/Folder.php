<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Folder extends Model
{
    use Auditable;

    public static string $auditModule = 'dosya';

    public const MAX_DEPTH = 8;

    protected $fillable = [
        'parent_id', 'name', 'created_by',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Kök klasör derinliği 1, altındaki 2 ...
     */
    public function depth(): int
    {
        $depth = 1;
        $current = $this;
        $seen = [$this->id => true];

        while ($current->parent_id !== null) {
            if (isset($seen[$current->parent_id])) {
                break;
            }
            $seen[$current->parent_id] = true;
            $current = $current->parent;
            if (! $current) {
                break;
            }
            $depth++;
        }

        return $depth;
    }

    /**
     * Bu klasörün alt ağacındaki maksimum ek derinlik (alt klasörü yoksa 0).
     */
    public function maxSubtreeDepth(): int
    {
        $children = $this->children()->get();
        if ($children->isEmpty()) {
            return 0;
        }

        $max = 0;
        foreach ($children as $child) {
            $max = max($max, 1 + $child->maxSubtreeDepth());
        }

        return $max;
    }

    /**
     * Hedef klasör bu klasörün kendisi veya alt klasörü mü? (Döngü koruması)
     */
    public function isAncestorOrSelf(?self $target): bool
    {
        $current = $target;
        $seen = [];

        while ($current !== null) {
            if ($current->id === $this->id) {
                return true;
            }
            if (isset($seen[$current->id])) {
                return true;
            }
            $seen[$current->id] = true;
            $current = $current->parent;
        }

        return false;
    }

    /**
     * Köken -> mevcut klasör sırasıyla breadcrumb dizisi.
     *
     * @return array<int, self>
     */
    public function breadcrumbs(): array
    {
        $trail = [];
        $current = $this;
        $seen = [];

        while ($current !== null && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            array_unshift($trail, $current);
            $current = $current->parent;
        }

        return $trail;
    }

    public static function siblingNameExists(?int $parentId, string $name, ?int $ignoreId = null): bool
    {
        return static::query()
            ->when($parentId === null, fn ($q) => $q->whereNull('parent_id'), fn ($q) => $q->where('parent_id', $parentId))
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }
}
