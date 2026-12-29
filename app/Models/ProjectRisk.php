<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRisk extends Model
{
    use Auditable;

    public static string $auditModule = 'proje';

    protected $fillable = [
        'project_id', 'title', 'category', 'probability', 'impact', 'risk_level',
        'mitigation_plan', 'owner_id', 'due_date', 'status', 'is_auto_detected',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'probability' => 'integer', 'impact' => 'integer', 'is_auto_detected' => 'boolean'];
    }

    public static function computeLevel(int $prob, int $impact): string
    {
        $score = $prob * $impact;

        return match (true) {
            $score >= 16 => 'kritik',
            $score >= 10 => 'yuksek',
            $score >= 5 => 'orta',
            default => 'dusuk',
        };
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TtoProject::class, 'project_id');
    }
}
