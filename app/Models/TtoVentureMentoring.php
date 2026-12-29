<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TtoVentureMentoring extends Model
{
    protected $fillable = ['venture_id', 'mentor_name', 'mentor_personnel_id', 'session_date', 'topic', 'notes', 'next_steps', 'created_by'];

    protected function casts(): array
    {
        return ['session_date' => 'date'];
    }

    public function venture(): BelongsTo
    {
        return $this->belongsTo(TtoVenture::class, 'venture_id');
    }

    public function mentorPersonnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'mentor_personnel_id');
    }
}
