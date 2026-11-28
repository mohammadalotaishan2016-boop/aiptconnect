<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait Auditable
{
    /**
     * Boot the auditable trait
     */
    public static function bootAuditable()
    {
        // Log creation
        static::created(function (Model $model) {
            $model->logAuditEvent('created', [], $model->getAttributes());
        });

        // Log updates
        static::updated(function (Model $model) {
            $changed = $model->getChanges();
            $original = array_intersect_key($model->getOriginal(), $changed);
            
            if (!empty($changed)) {
                $model->logAuditEvent('updated', $original, $changed);
            }
        });

        // Log deletion
        static::deleted(function (Model $model) {
            $model->logAuditEvent('deleted', $model->getAttributes(), []);
        });

        // Log restoration (for soft deletes)
        static::restored(function (Model $model) {
            $model->logAuditEvent('restored', [], $model->getAttributes());
        });
    }

    /**
     * Log an audit event
     */
    public function logAuditEvent(string $event, array $oldValues = [], array $newValues = []): void
    {
        // Skip logging if disabled
        if (config('audit.disabled', false)) {
            return;
        }

        // Skip certain events if configured
        $skipEvents = config('audit.skip_events', []);
        if (in_array($event, $skipEvents)) {
            return;
        }

        // Skip certain models if configured
        $skipModels = config('audit.skip_models', []);
        if (in_array(static::class, $skipModels)) {
            return;
        }

        // Skip if no changes detected for updates
        if ($event === 'updated' && empty($newValues)) {
            return;
        }

        $user = Auth::user();
        $changedFields = array_keys($newValues);

        // Filter out timestamps if configured
        if (config('audit.skip_timestamps', true)) {
            $changedFields = array_filter($changedFields, function ($field) {
                return !in_array($field, ['created_at', 'updated_at']);
            });
            $oldValues = array_filter($oldValues, function ($key) {
                return !in_array($key, ['created_at', 'updated_at']);
            }, ARRAY_FILTER_USE_KEY);
            $newValues = array_filter($newValues, function ($key) {
                return !in_array($key, ['created_at', 'updated_at']);
            }, ARRAY_FILTER_USE_KEY);
        }

        // Skip if no meaningful changes after filtering
        if (empty($changedFields) && $event === 'updated') {
            return;
        }

        AuditLog::create([
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'event' => $event,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changed_fields' => $changedFields,
            'user_type' => $user ? get_class($user) : null,
            'user_id' => $user?->id,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'url' => Request::fullUrl(),
            'method' => Request::method(),
            'tags' => $this->getAuditTags(),
            'notes' => $this->getAuditNotes($event),
        ]);
    }

    /**
     * Get audit tags for this model
     */
    protected function getAuditTags(): array
    {
        $tags = [];

        // Add module tag for HR models
        if (str_contains(static::class, 'Modules\\HR\\')) {
            $tags[] = 'hr_module';
        }

        // Add model type tag
        $tags[] = strtolower(class_basename(static::class));

        return $tags;
    }

    /**
     * Get audit notes for this event
     */
    protected function getAuditNotes(string $event): ?string
    {
        return null;
    }

    /**
     * Get audit logs for this model
     */
    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest();
    }

    /**
     * Get recent audit logs
     */
    public function recentAuditLogs(int $limit = 10)
    {
        return $this->auditLogs()->limit($limit);
    }

    /**
     * Get audit logs for specific event
     */
    public function auditLogsFor(string $event)
    {
        return $this->auditLogs()->where('event', $event);
    }

    /**
     * Get audit logs by user
     */
    public function auditLogsBy(int $userId)
    {
        return $this->auditLogs()->where('user_id', $userId);
    }

    /**
     * Get audit logs in date range
     */
    public function auditLogsBetween($startDate, $endDate)
    {
        return $this->auditLogs()->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Get the last audit log
     */
    public function lastAuditLog()
    {
        return $this->auditLogs()->first();
    }

    /**
     * Get audit logs count
     */
    public function getAuditLogsCountAttribute(): int
    {
        return $this->auditLogs()->count();
    }

    /**
     * Check if model was recently modified
     */
    public function wasRecentlyModified(int $minutes = 60): bool
    {
        $lastLog = $this->lastAuditLog();
        
        if (!$lastLog) {
            return false;
        }

        return (int) $lastLog->created_at->diffInMinutes(now(), true) <= $minutes;
    }

    /**
     * Get modification history summary
     */
    public function getModificationHistory(): array
    {
        $logs = $this->auditLogs()->get();
        
        return [
            'total_changes' => $logs->count(),
            'last_modified' => $logs->first()?->created_at,
            'first_created' => $logs->where('event', 'created')->first()?->created_at,
            'events' => $logs->groupBy('event')->map->count(),
            'users' => $logs->whereNotNull('user_id')->groupBy('user_id')->map->count(),
        ];
    }
}
