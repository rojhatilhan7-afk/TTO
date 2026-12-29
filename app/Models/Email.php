<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

class Email extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected array $auditExclude = ['body_html', 'body_text'];

    protected $fillable = [
        'email_account_id', 'direction', 'message_id', 'provider_uid', 'idempotency_key',
        'from_address', 'from_name', 'to_addresses', 'cc_addresses', 'bcc_addresses',
        'subject', 'body_text', 'body_html', 'sent_at', 'received_at',
        'is_read', 'is_private', 'status', 'delivery_status', 'send_attempts', 'last_error',
        'assigned_personnel_id', 'official_correspondence_id', 'project_ref', 'event_ref', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'to_addresses' => 'array',
            'cc_addresses' => 'array',
            'bcc_addresses' => 'array',
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
            'is_read' => 'boolean',
            'is_private' => 'boolean',
        ];
    }

    public static function incomingStatuses(): array
    {
        return [
            'okunmadi' => 'Okunmadı',
            'okundu' => 'Okundu',
            'incelendi' => 'İncelendi',
            'atandi' => 'Personele Atandı',
            'islemde' => 'İşlemde',
            'cevaplandi' => 'Cevaplandı',
            'tamamlandi' => 'Tamamlandı',
            'arsivlendi' => 'Arşivlendi',
        ];
    }

    public static function outgoingStatuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'kuyrukta' => 'Kuyrukta',
            'gonderildi' => 'Gönderildi',
            'basarisiz' => 'Başarısız',
            'arsivlendi' => 'Arşivlendi',
        ];
    }

    public static function deliveryStatuses(): array
    {
        return [
            'bekliyor' => 'Bekliyor',
            'gonderildi' => 'Gönderildi (Teslim Onaysız)',
            'teslim_edildi' => 'Teslim Edildi',
            'teslim_bilgisi_alinamadi' => 'Teslim Bilgisi Alınamadı',
            'basarisiz' => 'Başarısız',
        ];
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
            $q->where('is_private', false)
                ->orWhere('created_by', $user->id);
            if ($personnelId) {
                $q->orWhere('assigned_personnel_id', $personnelId);
            }
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if (! $this->is_private || $user->can('correspondence.private.view')) {
            return true;
        }
        if ($this->created_by === $user->id) {
            return true;
        }
        $personnelId = Personnel::where('user_id', $user->id)->value('id');

        return $personnelId && $this->assigned_personnel_id === $personnelId;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(EmailAccount::class, 'email_account_id');
    }

    public function assignedPersonnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assigned_personnel_id');
    }

    public function officialCorrespondence(): BelongsTo
    {
        return $this->belongsTo(OfficialCorrespondence::class, 'official_correspondence_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'email_attachments')->withTimestamps();
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(CorrespondenceStatusHistory::class, 'trackable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        $user = Auth::user();

        return static::query()
            ->visibleTo($user)
            ->where(function (Builder $w) use ($q) {
                $w->where('subject', 'like', "%{$q}%")
                    ->orWhere('from_address', 'like', "%{$q}%")
                    ->orWhere('from_name', 'like', "%{$q}%")
                    ->orWhere('project_ref', 'like', "%{$q}%")
                    ->orWhere('event_ref', 'like', "%{$q}%");
            })
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (self $e) => [
                'title' => $e->subject,
                'subtitle' => ($e->direction === 'incoming' ? 'Gelen' : 'Giden').' · '.$e->from_address,
                'url' => route('yazisma.eposta.show', $e),
            ])->all();
    }
}
