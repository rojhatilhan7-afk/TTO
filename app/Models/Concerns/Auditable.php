<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Modeli otomatik olarak işlem geçmişine (audit log) yazar.
 * Modelde isteğe bağlı: public static string $auditModule, protected array $auditExclude.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            AuditLog::record(
                $model->auditModule(), 'create', $model->auditLabel().' oluşturuldu',
                $model, null, $model->auditFilter($model->getAttributes())
            );
        });

        static::updated(function ($model) {
            $changes = $model->auditFilter($model->getChanges());
            unset($changes['updated_at']);
            if (empty($changes)) {
                return;
            }
            $old = array_intersect_key($model->auditFilter($model->getOriginal()), $changes);
            AuditLog::record(
                $model->auditModule(), 'update', $model->auditLabel().' güncellendi',
                $model, $old, $changes
            );
        });

        static::deleted(function ($model) {
            AuditLog::record(
                $model->auditModule(), 'delete', $model->auditLabel().' silindi',
                $model, $model->auditFilter($model->getOriginal()), null
            );
        });
    }

    public function auditModule(): string
    {
        return static::$auditModule ?? strtolower(class_basename($this));
    }

    public function auditLabel(): string
    {
        $name = $this->name ?? $this->title ?? $this->full_name ?? null;

        return class_basename($this).($name ? " “{$name}”" : " #{$this->getKey()}");
    }

    protected function auditFilter(array $values): array
    {
        $exclude = array_merge(['password', 'remember_token', 'updated_at', 'created_at'], $this->auditExclude ?? []);

        return array_diff_key($values, array_flip($exclude));
    }
}
