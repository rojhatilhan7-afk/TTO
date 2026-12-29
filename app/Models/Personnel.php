<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Personnel extends Model
{
    use Auditable;

    public static string $auditModule = 'personel';

    protected $table = 'personnel';

    protected array $auditExclude = ['national_id', 'birth_date', 'address', 'emergency_contact', 'photo_path'];

    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'email', 'phone', 'department', 'title', 'duty',
        'start_date', 'end_date', 'status', 'photo_path', 'national_id', 'birth_date', 'address',
        'emergency_contact', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'birth_date' => 'date',
            'national_id' => 'encrypted',
        ];
    }

    public static function statuses(): array
    {
        return ['aktif' => 'Aktif', 'izinli' => 'İzinli', 'pasif' => 'Pasif', 'ayrildi' => 'Ayrıldı'];
    }

    public static function statusTones(): array
    {
        return ['aktif' => 'success', 'izinli' => 'info', 'pasif' => 'secondary', 'ayrildi' => 'danger'];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function getStatusToneAttribute(): string
    {
        return self::statusTones()[$this->status] ?? 'secondary';
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getInitialsAttribute(): string
    {
        return collect([$this->first_name, $this->last_name])
            ->filter()
            ->map(fn ($p) => mb_strtoupper(mb_substr(trim($p), 0, 1)))
            ->implode('');
    }

    public function getMaskedNationalIdAttribute(): ?string
    {
        $val = $this->national_id;
        if (! $val) {
            return null;
        }
        $len = mb_strlen($val);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return mb_substr($val, 0, 3).str_repeat('*', max(1, $len - 5)).mb_substr($val, -2);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function positionHistories(): HasMany
    {
        return $this->hasMany(PersonnelPositionHistory::class)->orderByDesc('start_date')->orderByDesc('id');
    }

    public function interns(): HasMany
    {
        return $this->hasMany(Intern::class, 'supervisor_id');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['aktif', 'izinli']);
    }

    /**
     * Global arama (hassas alanlar asla aramaya veya sonuca dahil edilmez).
     *
     * @return array<int, array{title: string, subtitle: string, url: string}>
     */
    public static function globalSearch(string $q): array
    {
        $term = '%'.trim($q).'%';

        return static::query()
            ->select(['id', 'first_name', 'last_name', 'department', 'title'])
            ->where(function ($query) use ($term) {
                $query->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('department', 'like', $term)
                    ->orWhere('title', 'like', $term);
            })
            ->orderBy('first_name')
            ->limit(5)
            ->get()
            ->map(fn (self $p) => [
                'title' => $p->full_name,
                'subtitle' => collect([$p->department, $p->title])->filter()->implode(' · '),
                'url' => route('personel.show', $p),
            ])
            ->all();
    }
}
