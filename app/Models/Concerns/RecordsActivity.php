<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

trait RecordsActivity
{
    public static function bootRecordsActivity(): void
    {
        static::created(function (Model $model): void {
            if (! auth()->check()) {
                return;
            }

            ActivityLog::record(
                action: 'created',
                module: static::activityModule(),
                description: 'Menambahkan data '.static::activityLabel($model),
                model: $model,
                newValues: static::filterAuditableAttributes($model->getAttributes()),
            );
        });

        static::updated(function (Model $model): void {
            if (! auth()->check()) {
                return;
            }

            $dirty = static::filterAuditableAttributes($model->getChanges());
            if (empty($dirty)) {
                return;
            }

            $old = [];
            foreach (array_keys($dirty) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            ActivityLog::record(
                action: 'updated',
                module: static::activityModule(),
                description: 'Memperbarui data '.static::activityLabel($model),
                model: $model,
                oldValues: $old,
                newValues: $dirty,
            );
        });

        static::deleted(function (Model $model): void {
            if (! auth()->check()) {
                return;
            }

            ActivityLog::record(
                action: 'deleted',
                module: static::activityModule(),
                description: 'Menghapus data '.static::activityLabel($model),
                model: $model,
                oldValues: static::filterAuditableAttributes($model->getOriginal()),
            );
        });
    }

    protected static function activityModule(): string
    {
        return class_basename(static::class);
    }

    protected static function activityLabel(Model $model): string
    {
        $name = $model->getAttribute('full_name')
            ?? $model->getAttribute('title')
            ?? $model->getAttribute('name')
            ?? $model->getAttribute('report_number')
            ?? '#'.$model->getKey();

        return class_basename($model).' ('.$name.')';
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected static function filterAuditableAttributes(array $attributes): array
    {
        $excluded = ['password', 'remember_token', 'created_at', 'updated_at'];

        return collect($attributes)
            ->reject(fn ($v, $k) => in_array($k, $excluded, true))
            ->all();
    }
}
