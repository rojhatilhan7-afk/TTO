<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationHistory extends Model
{
    protected $fillable = [
        'user_id', 'category', 'operation', 'title', 'inputs_json', 'outputs_json',
        'expression', 'source_module', 'source_record_id',
    ];

    protected function casts(): array
    {
        return [
            'inputs_json' => 'array',
            'outputs_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function categories(): array
    {
        return [
            'standart' => 'Standart Hesap Makinesi',
            'finansal' => 'Finansal Hesaplamalar',
            'proje' => 'Proje Hesaplamaları',
            'egitim' => 'Eğitim ve Etkinlik',
            'demirbas' => 'Demirbaş ve Garanti',
        ];
    }
}
