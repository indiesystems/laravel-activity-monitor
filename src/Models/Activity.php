<?php

namespace IndieSystems\ActivityMonitor\Models;

use Carbon\Carbon;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    public $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Activity $activity) {
            if (!config('activity-monitor.tenant.enabled')) {
                return;
            }

            $resolver = config('activity-monitor.tenant.resolver');

            if (is_callable($resolver)) {
                $activity->tenant_id = $resolver();
            } elseif (function_exists('tenant') && tenant()) {
                $activity->tenant_id = tenant('id');
            }
        });
    }

    /**
     * Scope to filter activities by tenant.
     */
    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Get the short class name of the subject model.
     */
    public function getSubjectNameAttribute(): string
    {
        if (!$this->subject_type) {
            return '-';
        }

        try {
            if ($this->subject) {
                return (new \ReflectionClass($this->subject))->getShortName();
            }
            return class_basename($this->subject_type);
        } catch (\Exception $e) {
            return class_basename($this->subject_type);
        }
    }

    /**
     * Get the causer's display name.
     */
    public function getCauserNameAttribute(): string
    {
        return $this->causer?->name ?? __('System');
    }

    /**
     * Get created_at in the configured timezone for display.
     */
    public function getDisplayDateAttribute(): ?Carbon
    {
        if (!$this->created_at) {
            return null;
        }

        $timezone = config('activity-monitor.timezone');

        return $timezone ? $this->created_at->copy()->timezone($timezone) : $this->created_at;
    }

    /**
     * Get the Bootstrap badge class for a log name.
     */
    public function getLogBadgeClassAttribute(): string
    {
        return match ($this->log_name) {
            'security' => 'danger',
            'admin' => 'warning',
            'token' => 'info',
            'auth' => 'primary',
            'export' => 'success',
            default => 'secondary',
        };
    }
}
