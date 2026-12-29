<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSession extends Model
{
    protected $fillable = [
        'session_id', 'user_id', 'ip_address', 'user_agent', 'browser', 'os', 'device_type',
        'current_module', 'current_url', 'logged_in_at', 'last_activity_at', 'logged_out_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'logged_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Canlı durum: online (<=3dk), boşta (3-15dk), süresi dolmuş (>15dk), çıkış yapmış. */
    public function getLiveStatusAttribute(): string
    {
        if ($this->logged_out_at !== null || $this->status === 'cikis_yapmis') {
            return 'cikis_yapmis';
        }
        if (! $this->last_activity_at) {
            return 'suresi_dolmus';
        }
        $diff = (int) $this->last_activity_at->diffInMinutes(now());
        if ($diff <= 3) {
            return 'online';
        }
        if ($diff <= 15) {
            return 'bosta';
        }

        return 'suresi_dolmus';
    }

    public function getLiveStatusLabelAttribute(): string
    {
        return match ($this->live_status) {
            'online' => 'Online',
            'bosta' => 'Boşta',
            'cikis_yapmis' => 'Çıkış Yapmış',
            default => 'Oturumu Sona Ermiş',
        };
    }

    public function getLiveStatusToneAttribute(): string
    {
        return match ($this->live_status) {
            'online' => 'success',
            'bosta' => 'warning',
            'cikis_yapmis' => 'secondary',
            default => 'danger',
        };
    }

    public function getDurationTextAttribute(): string
    {
        if (! $this->logged_in_at) {
            return '—';
        }
        $end = $this->logged_out_at ?? $this->last_activity_at ?? now();
        $mins = max(0, (int) $this->logged_in_at->diffInMinutes($end));
        if ($mins < 60) {
            return "{$mins} dk";
        }
        $hours = intdiv($mins, 60);
        $rem = $mins % 60;

        return "{$hours} sa {$rem} dk";
    }

    /** @return array{browser: string, os: string, device_type: string} */
    public static function parseUserAgent(?string $ua): array
    {
        $ua = (string) $ua;
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'Chrome/') => 'Google Chrome',
            str_contains($ua, 'Firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Diğer',
        };
        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Diğer',
        };
        $device = match (true) {
            str_contains($ua, 'iPad'), str_contains($ua, 'Tablet') => 'Tablet',
            str_contains($ua, 'Mobile'), str_contains($ua, 'Android'), str_contains($ua, 'iPhone') => 'Mobil',
            default => 'Masaüstü',
        };

        return ['browser' => $browser, 'os' => $os, 'device_type' => $device];
    }
}
