<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternAttendance extends Model
{
    use Auditable;

    public static string $auditModule = 'stajyer';

    protected $fillable = ['intern_id', 'date', 'status', 'note', 'recorded_by'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /** @return array<string, string> */
    public static function statuses(): array
    {
        return [
            'geldi' => 'Geldi',
            'gelmedi' => 'Gelmedi',
            'izinli' => 'İzinli',
            'gec' => 'Geç',
        ];
    }

    /** @return array<string, string> */
    public static function statusTones(): array
    {
        return [
            'geldi' => 'success',
            'gelmedi' => 'danger',
            'izinli' => 'info',
            'gec' => 'warning',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statuses()[$this->status] ?? $this->status;
    }

    public function getStatusToneAttribute(): string
    {
        return self::statusTones()[$this->status] ?? 'secondary';
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
