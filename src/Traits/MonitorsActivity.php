<?php

namespace IndieSystems\ActivityMonitor\Traits;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Drop-in trait for Eloquent models to enable automatic activity logging
 * with sensible defaults.
 *
 * Logs only fillable, only dirty (changed) attributes, and excludes
 * sensitive fields like passwords and 2FA secrets.
 *
 * Usage:
 *   use MonitorsActivity;
 *
 * To exclude additional fields per-model, define:
 *   protected array $activitylogExcept = ['some_field'];
 */
trait MonitorsActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $sensitiveFields = config(
            'activity-monitor.sensitive_fields',
            ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes']
        );

        $excludeFields = $sensitiveFields;

        if (property_exists($this, 'activitylogExcept')) {
            $excludeFields = array_merge($excludeFields, $this->activitylogExcept);
        }

        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept($excludeFields)
            ->setDescriptionForEvent(fn(string $eventName) => "This model has been {$eventName}");
    }
}
