<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowInstance extends Model
{
    use Auditable;

    public static string $auditModule = 'is_akisi';

    protected $fillable = [
        'workflow_definition_id', 'definition_version', 'subject_type', 'subject_id',
        'subject_label', 'current_step', 'current_node_id', 'status',
        'step_logs_json', 'context_json', 'started_by', 'completed_at', 'due_at',
    ];

    protected function casts(): array
    {
        return [
            'step_logs_json' => 'array',
            'context_json' => 'array',
            'completed_at' => 'datetime',
            'due_at' => 'datetime',
            'current_step' => 'integer',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }
}
