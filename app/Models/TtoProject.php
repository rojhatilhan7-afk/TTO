<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TtoProject extends Model
{
    use Auditable;

    public static string $auditModule = 'proje';

    protected $fillable = [
        'project_no', 'title', 'project_type', 'program_name', 'applicant_name',
        'coordinator_name', 'coordinator_personnel_id', 'institution', 'partners',
        'objective', 'summary', 'start_date', 'end_date', 'duration_months',
        'total_budget', 'grant_amount', 'co_financing', 'expected_outputs',
        'expected_results', 'status', 'source_document_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_budget' => 'decimal:2',
            'grant_amount' => 'decimal:2',
            'co_financing' => 'decimal:2',
        ];
    }

    public static function statuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'basvuru' => 'Başvuru Yapıldı',
            'degerlendirmede' => 'Değerlendirmede',
            'desteklendi' => 'Desteklendi',
            'devam_ediyor' => 'Devam Ediyor',
            'tamamlandi' => 'Tamamlandı',
            'reddedildi' => 'Reddedildi',
            'iptal' => 'İptal',
        ];
    }

    public function workPackages(): HasMany
    {
        return $this->hasMany(TtoProjectWorkPackage::class, 'project_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'coordinator_personnel_id');
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'source_document_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::where('title', 'like', "%{$q}%")->orWhere('project_no', 'like', "%{$q}%")->orWhere('coordinator_name', 'like', "%{$q}%")
            ->latest('id')->limit(5)->get()->map(fn (self $p) => [
                'title' => $p->project_no.' · '.$p->title,
                'subtitle' => ($p->program_name ?: ($p->project_type ?: 'Proje')).' · '.(self::statuses()[$p->status] ?? $p->status),
                'url' => route('proje.show', $p),
            ])->all();
    }
}
