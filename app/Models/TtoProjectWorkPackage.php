<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TtoProjectWorkPackage extends Model
{
    protected $fillable = ['project_id', 'code', 'title', 'activities', 'deliverables', 'start_date', 'end_date', 'status'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TtoProject::class, 'project_id');
    }
}
