<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchItem extends Model
{
    protected $fillable = [
        'import_batch_id', 'sheet_name', 'row_number', 'classification', 'action',
        'target_type', 'target_id', 'matched_record_id',
        'raw_data_json', 'normalized_data_json', 'errors_json', 'suggestions_json',
        'record_updated_at_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'raw_data_json' => 'array',
            'normalized_data_json' => 'array',
            'errors_json' => 'array',
            'suggestions_json' => 'array',
            'record_updated_at_snapshot' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
