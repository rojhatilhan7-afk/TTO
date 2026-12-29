<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TtoTrainingParticipant extends Model
{
    protected $fillable = [
        'training_id', 'full_name', 'email', 'phone', 'institution',
        'role_type', 'attendance_status', 'registration_status', 'certificate_no', 'certificate_issued_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['certificate_issued_at' => 'date'];
    }

    public static function attendanceStatuses(): array
    {
        return ['kayitli' => 'Kayıtlı', 'katildi' => 'Katıldı', 'katilmadi' => 'Katılmadı'];
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(TtoTraining::class, 'training_id');
    }
}
