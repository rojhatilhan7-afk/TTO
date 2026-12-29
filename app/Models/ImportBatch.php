<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    use Auditable;

    public static string $auditModule = 'aktarim';

    protected array $auditExclude = ['sheets_json', 'headers_json', 'analysis_summary_json', 'selected_rows_json'];

    public const MAX_SIZE_KB = 25600; // 25 MB

    public const ALLOWED_EXTENSIONS = [
        'xlsx', 'xls', 'csv', 'tsv', 'ods', 'json', 'xml',
        'docx', 'txt', 'md', 'rtf', 'pdf', 'pptx',
        'png', 'jpg', 'jpeg', 'tiff',
    ];

    protected $fillable = [
        'batch_code', 'original_name', 'stored_path', 'extension', 'mime', 'file_size', 'file_hash',
        'detected_module', 'related_modules_json', 'detection_confidence', 'target_module', 'selected_sheet', 'header_row_index',
        'sheets_json', 'headers_json', 'mapping_json', 'mapping_confidence_json',
        'status', 'total_rows', 'valid_rows', 'missing_rows', 'error_rows', 'duplicate_rows',
        'new_rows', 'update_candidate_rows', 'imported_count', 'updated_count',
        'skipped_count', 'failed_count', 'analysis_summary_json', 'content_preview_text', 'selected_rows_json',
        'update_existing', 'last_error', 'user_id', 'confirmed_by', 'confirmed_at',
        'completed_at', 'rolled_back_by', 'rolled_back_at',
    ];

    protected function casts(): array
    {
        return [
            'sheets_json' => 'array',
            'related_modules_json' => 'array',
            'headers_json' => 'array',
            'mapping_json' => 'array',
            'mapping_confidence_json' => 'array',
            'analysis_summary_json' => 'array',
            'selected_rows_json' => 'array',
            'update_existing' => 'boolean',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    public static function statuses(): array
    {
        return [
            'yuklendi' => 'Yüklendi',
            'analiz_edildi' => 'Analiz Edildi',
            'onay_bekliyor' => 'Onay Bekliyor',
            'kuyrukta' => 'Kuyrukta',
            'isleniyor' => 'İşleniyor',
            'tamamlandi' => 'Tamamlandı',
            'kismi_tamamlandi' => 'Kısmi Tamamlandı',
            'basarisiz' => 'Başarısız',
            'geri_alindi' => 'Geri Alındı',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function rollbackUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rolled_back_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ImportBatchItem::class, 'import_batch_id')->orderBy('row_number');
    }

    public function canRollback(): bool
    {
        return in_array($this->status, ['tamamlandi', 'kismi_tamamlandi'], true)
            && $this->imported_count > 0
            && $this->rolled_back_at === null;
    }
}
