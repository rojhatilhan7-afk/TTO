<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TtoCollaboration extends Model
{
    use Auditable;

    public static string $auditModule = 'usi';

    protected $fillable = [
        'code', 'title', 'type', 'organization_id', 'academic_name', 'academic_department',
        'responsible_personnel_id', 'support_request_id', 'status', 'start_date', 'end_date',
        'budget', 'description', 'result_note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'budget' => 'decimal:2'];
    }

    public static function types(): array
    {
        return [
            'is_birligi_talebi' => 'İş Birliği Talebi',
            'eslestirme' => 'Firma-Akademisyen Eşleştirme',
            'sanayi_problemi' => 'Sanayi Problemi',
            'ortak_proje' => 'Ortak Proje',
            'danismanlik_arge' => 'Danışmanlık ve Ar-Ge',
            'protokol' => 'İş Birliği Protokolü',
        ];
    }

    public static function statuses(): array
    {
        return [
            'talep' => 'Talep Alındı',
            'eslestirme' => 'Eşleştirme Aşaması',
            'gorusme' => 'Görüşme / Toplantı',
            'protokol' => 'Protokol Aşaması',
            'aktif_proje' => 'Aktif Proje',
            'tamamlandi' => 'Tamamlandı',
            'iptal' => 'İptal',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(TtoOrganization::class, 'organization_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'responsible_personnel_id');
    }

    public function supportRequest(): BelongsTo
    {
        return $this->belongsTo(TtoSupportRequest::class, 'support_request_id');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(TtoCollaborationMeeting::class, 'collaboration_id')->orderByDesc('meeting_date');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::with('organization')->where('title', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")->orWhere('academic_name', 'like', "%{$q}%")
            ->latest('id')->limit(5)->get()->map(fn (self $c) => [
                'title' => $c->code.' · '.$c->title,
                'subtitle' => ($c->organization?->name ?? '—').' · '.(self::types()[$c->type] ?? $c->type),
                'url' => route('usi.show', $c),
            ])->all();
    }
}
