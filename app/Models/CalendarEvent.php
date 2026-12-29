<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    use Auditable;

    public static string $auditModule = 'takvim';

    protected $fillable = [
        'title', 'module', 'source_type', 'source_id', 'start_at', 'end_at',
        'all_day', 'location', 'color', 'description', 'created_by',
    ];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'all_day' => 'boolean'];
    }
}
