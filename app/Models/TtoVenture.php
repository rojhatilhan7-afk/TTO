<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TtoVenture extends Model
{
    use Auditable;

    public static string $auditModule = 'girisimcilik';

    protected $fillable = [
        'code', 'name', 'founder_name', 'founder_email', 'founder_phone', 'team_members',
        'stage', 'sector', 'organization_id', 'mentor_personnel_id', 'training_id',
        'business_idea', 'evaluation_score', 'evaluation_note', 'investment_status',
        'applied_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['applied_at' => 'date'];
    }

    public static function stages(): array
    {
        return [
            'basvuru' => 'Başvuru Alındı',
            'is_fikri' => 'İş Fikri',
            'is_plani' => 'İş Planı',
            'on_kulucka' => 'Ön Kuluçka',
            'kulucka' => 'Kuluçka',
            'yatirim_sureci' => 'Yatırım / Destek Süreci',
            'mezun' => 'Mezun',
            'reddedildi' => 'Reddedildi',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(TtoOrganization::class, 'organization_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'mentor_personnel_id');
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(TtoTraining::class, 'training_id');
    }

    public function mentorings(): HasMany
    {
        return $this->hasMany(TtoVentureMentoring::class, 'venture_id')->orderByDesc('session_date');
    }

    public function ipRecords(): HasMany
    {
        return $this->hasMany(TtoIpRecord::class, 'venture_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")->orWhere('founder_name', 'like', "%{$q}%")
            ->latest('id')->limit(5)->get()->map(fn (self $v) => [
                'title' => $v->code.' · '.$v->name,
                'subtitle' => $v->founder_name.' · '.(self::stages()[$v->stage] ?? $v->stage),
                'url' => route('girisimcilik.show', $v),
            ])->all();
    }
}
