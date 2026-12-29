<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

class DataField extends Model
{
    use Auditable;

    public static string $auditModule = 'veri';

    public const TYPES = [
        'text' => 'Kısa Metin',
        'textarea' => 'Uzun Metin',
        'number' => 'Sayı',
        'date' => 'Tarih',
        'select' => 'Seçim Listesi',
        'boolean' => 'Evet / Hayır',
        'email' => 'E-posta',
        'url' => 'Web Adresi (URL)',
    ];

    protected $fillable = [
        'data_category_id', 'label', 'key', 'type', 'options',
        'is_required', 'sort_order', 'show_in_list',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'show_in_list' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DataCategory::class, 'data_category_id');
    }

    /**
     * Sunucu tarafı doğrulama kuralları (kayıt oluşturma/güncelleme/içe aktarma).
     *
     * @return array<int, mixed>
     */
    public function validationRules(): array
    {
        $rules = [];

        if ($this->type === 'boolean') {
            $rules[] = $this->is_required ? 'required' : 'nullable';
            $rules[] = 'boolean';

            return $rules;
        }

        $rules[] = $this->is_required ? 'required' : 'nullable';

        match ($this->type) {
            'text' => array_push($rules, 'string', 'max:500'),
            'textarea' => array_push($rules, 'string', 'max:5000'),
            'number' => array_push($rules, 'numeric'),
            'date' => array_push($rules, 'date'),
            'email' => array_push($rules, 'email', 'max:255'),
            'url' => array_push($rules, 'url', 'max:1000'),
            'select' => array_push($rules, 'string', Rule::in($this->options ?? [])),
            default => array_push($rules, 'string', 'max:500'),
        };

        return $rules;
    }

    public function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($this->type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Evet' : 'Hayır',
            'number' => is_numeric($value) ? rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') : (string) $value,
            'date' => strtotime((string) $value) ? date('d.m.Y', strtotime((string) $value)) : (string) $value,
            default => (string) $value,
        };
    }
}
