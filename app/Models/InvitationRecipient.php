<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class InvitationRecipient extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected array $auditExclude = ['rsvp_token'];

    protected $fillable = [
        'invitation_letter_id', 'full_name', 'institution', 'email',
        'status', 'rsvp_token', 'rsvp_responded_at', 'rsvp_note',
        'sent_at', 'email_id', 'pdf_document_id',
    ];

    protected function casts(): array
    {
        return [
            'rsvp_responded_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $recipient) {
            if (empty($recipient->rsvp_token)) {
                $recipient->rsvp_token = Str::random(64);
            }
        });
    }

    public static function statuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'hazirlaniyor' => 'Hazırlanıyor',
            'gonderildi' => 'Gönderildi',
            'teslim_edildi' => 'Teslim Edildi',
            'katilim_bekleniyor' => 'Katılım Bekleniyor',
            'katilim_onaylandi' => 'Katılım Onaylandı',
            'katilim_reddedildi' => 'Katılım Reddedildi',
            'cevap_vermedi' => 'Cevap Vermedi',
            'iptal' => 'İptal Edildi',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function letter(): BelongsTo
    {
        return $this->belongsTo(InvitationLetter::class, 'invitation_letter_id');
    }

    public function emailRecord(): BelongsTo
    {
        return $this->belongsTo(Email::class, 'email_id');
    }

    public function pdfDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'pdf_document_id');
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(CorrespondenceStatusHistory::class, 'trackable')->latest('id');
    }
}
