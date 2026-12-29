<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TtoSupportRequest extends Model
{
    use Auditable;

    public static string $auditModule = 'destek';

    protected $fillable = [
        'request_no', 'title', 'requester_type', 'requester_name', 'requester_email',
        'organization_id', 'category', 'priority', 'status', 'responsible_personnel_id',
        'description', 'evaluation_note', 'result_note', 'due_date', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime'];
    }

    public static function categories(): array
    {
        return [
            'proje_hazirlama' => 'Proje Hazırlama Desteği',
            'fon_hibe' => 'Fon ve Hibe Bilgilendirmesi',
            'akademik_danismanlik' => 'Akademik Danışmanlık',
            'teknik_destek' => 'Teknik Destek',
        ];
    }

    public static function statuses(): array
    {
        return [
            'basvuru_alindi' => 'Başvuru Alındı',
            'inceleniyor' => 'İnceleniyor',
            'atandi' => 'Personel Atandı',
            'islemde' => 'İşlemde',
            'degerlendirildi' => 'Değerlendirildi',
            'tamamlandi' => 'Tamamlandı',
            'reddedildi' => 'Reddedildi',
        ];
    }

    public static function priorities(): array
    {
        return ['dusuk' => 'Düşük', 'normal' => 'Normal', 'yuksek' => 'Yüksek', 'acil' => 'Acil'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(TtoOrganization::class, 'organization_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'responsible_personnel_id');
    }

    public function collaborations(): HasMany
    {
        return $this->hasMany(TtoCollaboration::class, 'support_request_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::where('title', 'like', "%{$q}%")->orWhere('request_no', 'like', "%{$q}%")->orWhere('requester_name', 'like', "%{$q}%")
            ->latest('id')->limit(5)->get()->map(fn (self $r) => [
                'title' => $r->request_no.' · '.$r->title,
                'subtitle' => $r->requester_name.' · '.(self::categories()[$r->category] ?? $r->category),
                'url' => route('destek.show', $r),
            ])->all();
    }
}
