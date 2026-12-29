<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class OfficialCorrespondence extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected $fillable = [
        'direction', 'tracking_no', 'institution', 'institution_unit', 'contact_person',
        'subject', 'description', 'expected_document_type',
        'letter_date', 'due_date', 'response_date', 'sent_at',
        'priority', 'status', 'is_private', 'expects_reply',
        'responsible_personnel_id', 'prepared_by_id', 'approved_by_id',
        'signature_status', 'delivery_method', 'delivery_proof_type',
        'delivery_proof_date', 'delivery_proof_status', 'delivery_proof_note',
        'result_note', 'project_ref', 'event_ref', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'due_date' => 'date',
            'response_date' => 'date',
            'sent_at' => 'datetime',
            'delivery_proof_date' => 'datetime',
            'is_private' => 'boolean',
            'expects_reply' => 'boolean',
        ];
    }

    public static function expectedStatuses(): array
    {
        return [
            'hazirlik' => 'Hazırlık',
            'talep_gonderildi' => 'Talep Gönderildi',
            'cevap_bekleniyor' => 'Cevap Bekleniyor',
            'kismi_cevap_alindi' => 'Kısmi Cevap Alındı',
            'cevap_alindi' => 'Cevap Alındı',
            'inceleniyor' => 'İnceleniyor',
            'sonuclandirildi' => 'Sonuçlandırıldı',
            'iptal_edildi' => 'İptal Edildi',
        ];
    }

    public static function outgoingStatuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'hazirlaniyor' => 'Hazırlanıyor',
            'onay_bekliyor' => 'Onay Bekliyor',
            'onaylandi' => 'Onaylandı',
            'imzalandi' => 'İmzalandı',
            'gonderildi' => 'Gönderildi',
            'cevap_bekliyor' => 'Cevap Bekliyor',
            'cevaplandi' => 'Cevaplandı',
            'inceleniyor' => 'İnceleniyor',
            'sonuclandirildi' => 'Sonuçlandırıldı',
            'iptal_edildi' => 'İptal Edildi',
        ];
    }

    public static function priorities(): array
    {
        return ['dusuk' => 'Düşük', 'normal' => 'Normal', 'yuksek' => 'Yüksek', 'acil' => 'Acil'];
    }

    public static function signatureStatuses(): array
    {
        return [
            'yok' => 'İmza Yok',
            'imza_bekliyor' => 'İmza Bekliyor',
            'islak_imzali' => 'Islak İmzalı',
            'e_imza_hazirlik' => 'E-İmza (Entegrasyon Hazırlık)',
        ];
    }

    public static function deliveryMethods(): array
    {
        return [
            'eposta' => 'E-Posta (Resmî Tebligat Değildir)',
            'elden' => 'Elden Teslim',
            'kargo' => 'Kargo / Kurye',
            'posta' => 'İadeli Taahhütlü Posta',
            'kep_hazirlik' => 'KEP (Entegrasyon Hazırlık)',
            'uets_hazirlik' => 'UETS (Entegrasyon Hazırlık)',
        ];
    }

    public static function proofTypes(): array
    {
        return [
            'eposta_gonderim' => 'E-Posta Gönderim Kaydı',
            'eposta_teslim' => 'E-Posta Teslim Bilgisi',
            'fiziksel_teslim' => 'Fiziksel Evrak Teslim Kaydı',
            'kep_kaniti' => 'KEP Gönderim/Teslim Kanıtı (Hazırlık)',
            'e_imza_dogrulama' => 'Elektronik İmza Doğrulama (Hazırlık)',
            'resmi_tebligat' => 'Resmî Tebligat Sonucu',
        ];
    }

    public static function proofStatuses(): array
    {
        return [
            'belirsiz' => 'Belirsiz / Bekleniyor',
            'dogrulanmadi' => 'Doğrulanmadı',
            'dogrulandi' => 'Doğrulandı',
        ];
    }

    public static function terminalStatuses(): array
    {
        return ['sonuclandirildi', 'iptal_edildi'];
    }

    public function allowedNextStatuses(): array
    {
        if ($this->direction === 'expected') {
            return match ($this->status) {
                'hazirlik' => ['talep_gonderildi', 'cevap_bekleniyor', 'iptal_edildi'],
                'talep_gonderildi' => ['cevap_bekleniyor', 'kismi_cevap_alindi', 'cevap_alindi', 'iptal_edildi'],
                'cevap_bekleniyor' => ['kismi_cevap_alindi', 'cevap_alindi', 'iptal_edildi'],
                'kismi_cevap_alindi' => ['cevap_alindi', 'inceleniyor', 'sonuclandirildi', 'iptal_edildi'],
                'cevap_alindi' => ['inceleniyor', 'sonuclandirildi'],
                'inceleniyor' => ['sonuclandirildi', 'cevap_bekleniyor'],
                default => [],
            };
        }

        return match ($this->status) {
            'taslak' => ['hazirlaniyor', 'onay_bekliyor', 'iptal_edildi'],
            'hazirlaniyor' => ['onay_bekliyor', 'onaylandi', 'iptal_edildi'],
            'onay_bekliyor' => ['onaylandi', 'hazirlaniyor', 'iptal_edildi'],
            'onaylandi' => ['imzalandi', 'gonderildi', 'iptal_edildi'],
            'imzalandi' => ['gonderildi', 'iptal_edildi'],
            'gonderildi' => ['cevap_bekliyor', 'cevaplandi', 'sonuclandirildi'],
            'cevap_bekliyor' => ['cevaplandi', 'inceleniyor', 'sonuclandirildi', 'iptal_edildi'],
            'cevaplandi' => ['inceleniyor', 'sonuclandirildi'],
            'inceleniyor' => ['sonuclandirildi'],
            default => [],
        };
    }

    public function getStatusLabelAttribute(): string
    {
        $map = $this->direction === 'expected' ? self::expectedStatuses() : self::outgoingStatuses();

        return $map[$this->status] ?? $this->status;
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date !== null
            && $this->due_date->lt(Carbon::today())
            && ! in_array($this->status, self::terminalStatuses(), true)
            && ! in_array($this->status, ['cevap_alindi', 'cevaplandi'], true);
    }

    public function getOverdueDaysAttribute(): int
    {
        if (! $this->is_overdue) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(Carbon::today());
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->can('correspondence.private.view')) {
            return $query;
        }
        $personnelId = Personnel::where('user_id', $user->id)->value('id');

        return $query->where(function (Builder $q) use ($user, $personnelId) {
            $q->where('is_private', false)->orWhere('created_by', $user->id);
            if ($personnelId) {
                $q->orWhere('responsible_personnel_id', $personnelId);
            }
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if (! $this->is_private || $user->can('correspondence.private.view') || $this->created_by === $user->id) {
            return true;
        }
        $personnelId = Personnel::where('user_id', $user->id)->value('id');

        return $personnelId && $this->responsible_personnel_id === $personnelId;
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotNull('due_date')
            ->whereDate('due_date', '<', Carbon::today())
            ->whereNotIn('status', ['sonuclandirildi', 'iptal_edildi', 'cevap_alindi', 'cevaplandi']);
    }

    public function scopeAwaitingReply(Builder $query): Builder
    {
        return $query->whereIn('status', ['talep_gonderildi', 'cevap_bekleniyor', 'kismi_cevap_alindi', 'cevap_bekliyor']);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'responsible_personnel_id');
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'prepared_by_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'approved_by_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class, 'official_correspondence_id');
    }

    public function registers(): HasMany
    {
        return $this->hasMany(DocumentRegister::class, 'official_correspondence_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(CorrespondenceStatusHistory::class, 'trackable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::query()
            ->visibleTo(Auth::user())
            ->where(function (Builder $w) use ($q) {
                $w->where('tracking_no', 'like', "%{$q}%")
                    ->orWhere('institution', 'like', "%{$q}%")
                    ->orWhere('contact_person', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhere('project_ref', 'like', "%{$q}%")
                    ->orWhere('event_ref', 'like', "%{$q}%");
            })
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (self $c) => [
                'title' => $c->tracking_no.' · '.$c->subject,
                'subtitle' => $c->institution.' · '.$c->status_label,
                'url' => route($c->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $c),
            ])->all();
    }
}
