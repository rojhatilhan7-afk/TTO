<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TtoTraining extends Model
{
    use Auditable;

    public static string $auditModule = 'egitim';

    protected $fillable = [
        'code', 'title', 'type', 'category_label', 'description', 'trainer_name', 'trainer_institution',
        'trainer_personnel_id', 'location', 'start_date', 'start_time', 'end_date', 'end_time', 'duration_hours',
        'capacity', 'status', 'responsible_personnel_id', 'result_summary', 'created_by',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'duration_hours' => 'decimal:1'];
    }

    public static function types(): array
    {
        return [
            'egitim_programi' => 'Eğitim Programı',
            'seminer' => 'Seminer',
            'konferans' => 'Konferans',
            'workshop' => 'Workshop / Atölye',
        ];
    }

    public static function statuses(): array
    {
        return [
            'planlandi' => 'Planlandı',
            'kayit_acik' => 'Kayıt Açık',
            'devam_ediyor' => 'Devam Ediyor',
            'tamamlandi' => 'Tamamlandı',
            'iptal' => 'İptal Edildi',
        ];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TtoTrainingParticipant::class, 'training_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'responsible_personnel_id');
    }

    public function trainerPersonnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'trainer_personnel_id');
    }

    public function ventures(): HasMany
    {
        return $this->hasMany(TtoVenture::class, 'training_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::where('title', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")->orWhere('trainer_name', 'like', "%{$q}%")
            ->latest('id')->limit(5)->get()->map(fn (self $t) => [
                'title' => $t->code.' · '.$t->title,
                'subtitle' => (self::types()[$t->type] ?? $t->type).' · '.$t->start_date?->format('d.m.Y'),
                'url' => route('egitim.show', $t),
            ])->all();
    }
}
