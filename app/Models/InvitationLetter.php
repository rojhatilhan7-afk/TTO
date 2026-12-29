<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class InvitationLetter extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected $fillable = [
        'title', 'event_name', 'event_date', 'invitation_date',
        'subject', 'body', 'status', 'email_account_id', 'event_ref', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'invitation_date' => 'date',
        ];
    }

    public static function statuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'hazirlaniyor' => 'Hazırlanıyor',
            'gonderildi' => 'Gönderildi',
            'tamamlandi' => 'Tamamlandı',
            'iptal' => 'İptal Edildi',
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(InvitationRecipient::class);
    }

    public function emailAccount(): BelongsTo
    {
        return $this->belongsTo(EmailAccount::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'attachable')->latest('id');
    }

    public static function globalSearch(string $q): array
    {
        return static::query()
            ->where(function (Builder $w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                    ->orWhere('event_name', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%");
            })
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (self $l) => [
                'title' => $l->title,
                'subtitle' => $l->event_name.($l->event_date ? ' · '.$l->event_date->format('d.m.Y') : ''),
                'url' => route('yazisma.davet.show', $l),
            ])->all();
    }
}
