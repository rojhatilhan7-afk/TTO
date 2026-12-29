<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectTask extends Model
{
    use Auditable;

    public static string $auditModule = 'proje';

    protected $fillable = [
        'project_id', 'work_package_id', 'depends_on_task_id', 'title', 'assignee_id',
        'start_date', 'end_date', 'actual_end_date', 'progress_percent', 'priority', 'status', 'deliverable',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'actual_end_date' => 'date', 'progress_percent' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TtoProject::class, 'project_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function dependsOn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'depends_on_task_id');
    }
}
