<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialTransaction extends Model
{
    use Auditable;

    public static string $auditModule = 'finans';

    protected $fillable = [
        'tx_no', 'budget_id', 'type', 'category', 'amount', 'vat_rate', 'vat_amount', 'total_amount',
        'tx_date', 'payment_status', 'payment_date', 'supplier', 'accounting_code',
        'related_type', 'related_id', 'calculation_history_id', 'status', 'reversed_of_id',
        'approved_by', 'approved_at', 'description', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2', 'vat_rate' => 'decimal:2', 'vat_amount' => 'decimal:2',
            'total_amount' => 'decimal:2', 'tx_date' => 'date', 'payment_date' => 'date', 'approved_at' => 'datetime',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }
}
