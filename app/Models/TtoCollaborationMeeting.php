<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TtoCollaborationMeeting extends Model
{
    protected $fillable = ['collaboration_id', 'meeting_date', 'location', 'participants', 'summary', 'decisions', 'created_by'];

    protected function casts(): array
    {
        return ['meeting_date' => 'datetime'];
    }

    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(TtoCollaboration::class, 'collaboration_id');
    }
}
