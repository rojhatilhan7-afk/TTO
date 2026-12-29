<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataCategory extends Model
{
    use Auditable;

    public static string $auditModule = 'veri';

    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function fields(): HasMany
    {
        return $this->hasMany(DataField::class)->orderBy('sort_order')->orderBy('id');
    }

    public function listFields(): HasMany
    {
        return $this->hasMany(DataField::class)
            ->where('show_in_list', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(DataRecord::class);
    }
}
