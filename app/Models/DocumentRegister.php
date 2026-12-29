<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

class DocumentRegister extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected $fillable = [
        'direction', 'register_no', 'document_date', 'received_or_sent_at',
        'institution', 'sender_or_recipient', 'subject', 'document_type', 'unit',
        'delivery_method', 'delivery_proof_type', 'delivery_proof_status', 'delivery_proof_note',
        'status', 'is_private', 'related_personnel_id', 'prepared_by_id', 'approved_by_id',
        'official_correspondence_id', 'result_note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'received_or_sent_at' => 'datetime',
            'is_private' => 'boolean',
        ];
    }

    public static function statuses(): array
    {
        return [
            'kaydedildi' => 'Kaydedildi',
            'islemde' => 'İşlemde',
            'tamamlandi' => 'Tamamlandı',
            'arsivlendi' => 'Arşivlendi',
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
            $q->where('is_private', false)->orWhere('created_by', $user->id);
            if ($personnelId) {
                $q->orWhere('related_personnel_id', $personnelId);
            }
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if (! $this->is_private || $user->can('correspondence.private.view') || $this->created_by === $user->id) {
            return true;
        }
        $personnelId = Personnel::where('user_id', $user->id)->value('id');

        return $personnelId && $this->related_personnel_id === $personnelId;
    }

    public function relatedPersonnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'related_personnel_id');
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'prepared_by_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'approved_by_id');
    }

    public function correspondence(): BelongsTo
    {
        return $this->belongsTo(OfficialCorrespondence::class, 'official_correspondence_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
                $w->where('register_no', 'like', "%{$q}%")
                    ->orWhere('institution', 'like', "%{$q}%")
                    ->orWhere('sender_or_recipient', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%");
            })
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (self $r) => [
                'title' => $r->register_no.' · '.$r->subject,
                'subtitle' => ($r->direction === 'incoming' ? 'Gelen Evrak' : 'Giden Evrak').' · '.$r->institution,
                'url' => route('yazisma.evrak.show', $r),
            ])->all();
    }
}
