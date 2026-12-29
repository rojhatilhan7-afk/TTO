<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    use Auditable;

    public static string $auditModule = 'finans';

    protected $fillable = [
        'code', 'title', 'fiscal_year', 'scope_type', 'scope_id', 'department',
        'planned_amount', 'revised_amount', 'status', 'approved_by', 'approved_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['planned_amount' => 'decimal:2', 'revised_amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    public function getEffectiveAmountAttribute(): float
    {
        return (float) ($this->revised_amount ?? $this->planned_amount);
    }
}
