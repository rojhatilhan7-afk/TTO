<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TtoIpRecord extends Model
{
    use Auditable;

    public static string $auditModule = 'fsmh';

    protected $fillable = [
        'record_no', 'title', 'ip_type', 'inventors', 'academic_personnel_id',
        'organization_id', 'venture_id', 'application_no', 'application_date', 'deadline_date',
        'attorney_name', 'registry_office', 'status', 'evaluation_note',
        'licensing_status', 'commercialization_note', 'responsible_personnel_id', 'created_by',
    ];

    protected function casts(): array
    {
        return ['application_date' => 'date', 'deadline_date' => 'date'];
    }

    public static function ipTypes(): array
    {
        return [
            'bulus_bildirimi' => 'Buluş Bildirimi',
            'patent' => 'Patent Başvurusu',
            'faydali_model' => 'Faydalı Model',
            'marka' => 'Marka Başvurusu',
            'tasarim' => 'Tasarım Başvurusu',
        ];
    }

    public static function statuses(): array
    {
        return [
            'bildirim_alindi' => 'Bildirim Alındı',
            'degerlendiriliyor' => 'Değerlendiriliyor',
            'basvuru_yapildi' => 'Başvuru Yapıldı',
            'incelemede' => 'İncelemede',
            'tescil_edildi' => 'Tescil Edildi',
            'lisanslandi' => 'Lisanslandı',
            'ticarilestirildi' => 'Ticarileştirildi',
            'reddedildi' => 'Reddedildi',
            'iptal' => 'İptal',
        ];
    }

    public function academic(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'academic_personnel_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'responsible_personnel_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(TtoOrganization::class, 'organization_id');
    }

    public function venture(): BelongsTo
    {
        return $this->belongsTo(TtoVenture::class, 'venture_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::where('title', 'like', "%{$q}%")->orWhere('record_no', 'like', "%{$q}%")->orWhere('application_no', 'like', "%{$q}%")->orWhere('inventors', 'like', "%{$q}%")
            ->latest('id')->limit(5)->get()->map(fn (self $ip) => [
                'title' => $ip->record_no.' · '.$ip->title,
                'subtitle' => (self::ipTypes()[$ip->ip_type] ?? $ip->ip_type).' · '.(self::statuses()[$ip->status] ?? $ip->status),
                'url' => route('fsmh.show', $ip),
            ])->all();
    }
}
