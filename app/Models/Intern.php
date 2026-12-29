<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Intern extends Model
{
    use Auditable;

    public static string $auditModule = 'stajyer';

    protected $fillable = [
        'full_name', 'university', 'faculty', 'department', 'grade',
        'phone', 'email', 'type', 'start_date', 'end_date',
        'supervisor_id', 'duty_area', 'status', 'decision_note', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** @return array<string, string> */
    public static function statuses(): array
    {
        return [
            'basvuru_alindi' => 'Başvuru Alındı',
            'degerlendiriliyor' => 'Değerlendiriliyor',
            'kabul_edildi' => 'Kabul Edildi',
            'reddedildi' => 'Reddedildi',
            'staj_basladi' => 'Staj Başladı',
            'devam_ediyor' => 'Devam Ediyor',
            'tamamlandi' => 'Tamamlandı',
            'ayrildi' => 'Ayrıldı',
        ];
    }

    /** @return array<string, string> */
    public static function statusTones(): array
    {
        return [
            'basvuru_alindi' => 'secondary',
            'degerlendiriliyor' => 'info',
            'kabul_edildi' => 'primary',
            'reddedildi' => 'danger',
            'staj_basladi' => 'info',
            'devam_ediyor' => 'success',
            'tamamlandi' => 'success',
            'ayrildi' => 'warning',
        ];
    }

    /** @return array<string, string> */
    public static function types(): array
    {
        return [
            'zorunlu' => 'Zorunlu Staj',
            'gonullu' => 'Gönüllü Staj',
            'uzun_donem' => 'Uzun Dönem Staj',
        ];
    }

    /**
     * İzin verilen durum geçişleri.
     *
     * @return array<string, array<int, string>>
     */
    public static function transitionMap(): array
    {
        return [
            'basvuru_alindi' => ['degerlendiriliyor', 'kabul_edildi', 'reddedildi'],
            'degerlendiriliyor' => ['kabul_edildi', 'reddedildi'],
            'kabul_edildi' => ['staj_basladi', 'devam_ediyor', 'ayrildi', 'reddedildi'],
            'reddedildi' => ['degerlendiriliyor'],
            'staj_basladi' => ['devam_ediyor', 'tamamlandi', 'ayrildi'],
            'devam_ediyor' => ['tamamlandi', 'ayrildi'],
            'tamamlandi' => [],
            'ayrildi' => [],
        ];
    }

    /** @return array<int, string> */
    public function allowedNextStatuses(): array
    {
        return self::transitionMap()[$this->status] ?? [];
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        if ($targetStatus === $this->status) {
            return true;
        }

        return in_array($targetStatus, $this->allowedNextStatuses(), true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function getStatusToneAttribute(): string
    {
        return self::statusTones()[$this->status] ?? 'secondary';
    }

    public function getTypeLabelAttribute(): string
    {
        return self::types()[$this->type] ?? $this->type;
    }

    public function isEndingSoon(int $days = 7): bool
    {
        if (! in_array($this->status, ['staj_basladi', 'devam_ediyor'], true) || ! $this->end_date) {
            return false;
        }

        $today = Carbon::today();

        return $this->end_date->between($today, $today->copy()->addDays($days));
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'supervisor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(InternAttendance::class)->orderByDesc('date');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InternActivity::class)->orderByDesc('date')->orderByDesc('id');
    }

    public function scopeActiveForAttendance($query)
    {
        return $query->whereIn('status', ['staj_basladi', 'devam_ediyor']);
    }

    /** @return array<int, array{title: string, subtitle: string, url: string}> */
    public static function globalSearch(string $q): array
    {
        $term = '%'.trim($q).'%';

        return static::query()
            ->select(['id', 'full_name', 'university', 'department', 'status'])
            ->where(function ($query) use ($term) {
                $query->where('full_name', 'like', $term)
                    ->orWhere('university', 'like', $term)
                    ->orWhere('department', 'like', $term)
                    ->orWhere('duty_area', 'like', $term);
            })
            ->orderBy('full_name')
            ->limit(5)
            ->get()
            ->map(fn (self $i) => [
                'title' => $i->full_name,
                'subtitle' => collect([$i->university, $i->department, $i->status_label])->filter()->implode(' · '),
                'url' => route('stajyer.show', $i),
            ])
            ->all();
    }

    /**
     * Başlangıcı ≤7 gün kalan kabul_edildi ve bitişi ≤7 gün kalan staj_basladi|devam_ediyor kayıtları için bildirimler.
     *
     * @return array<int, array<string, string>>
     */
    public static function notificationAlerts(): array
    {
        $today = Carbon::today();
        $limit = $today->copy()->addDays(7);
        $alerts = [];

        $starting = static::query()
            ->where('status', 'kabul_edildi')
            ->whereBetween('start_date', [$today->toDateString(), $limit->toDateString()])
            ->get();

        foreach ($starting as $i) {
            $alerts[] = [
                'key' => "stajyer-baslangic-{$i->id}-{$i->start_date->format('Y-m-d')}",
                'title' => "Yaklaşan staj başlangıcı: {$i->full_name}",
                'body' => "{$i->university} · Başlangıç tarihi: {$i->start_date->format('d.m.Y')}",
                'tone' => 'info',
                'icon' => 'bi-calendar-event',
                'url' => route('stajyer.show', $i),
                'permission' => 'stajyer.view',
            ];
        }

        $ending = static::query()
            ->whereIn('status', ['staj_basladi', 'devam_ediyor'])
            ->whereBetween('end_date', [$today->toDateString(), $limit->toDateString()])
            ->get();

        foreach ($ending as $i) {
            $alerts[] = [
                'key' => "stajyer-bitis-{$i->id}-{$i->end_date->format('Y-m-d')}",
                'title' => "Yaklaşan staj bitişi: {$i->full_name}",
                'body' => "{$i->university} · Bitiş tarihi: {$i->end_date->format('d.m.Y')}",
                'tone' => 'warning',
                'icon' => 'bi-hourglass-split',
                'url' => route('stajyer.show', $i),
                'permission' => 'stajyer.view',
            ];
        }

        return $alerts;
    }
}
