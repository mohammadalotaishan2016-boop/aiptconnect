<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'auditable_type',
        'auditable_id',
        'event',
        'old_values',
        'new_values',
        'changed_fields',
        'user_type',
        'user_id',
        'ip_address',
        'user_agent',
        'url',
        'method',
        'tags',
        'notes',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_fields' => 'array',
        'tags' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the auditable model
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the user who performed the action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for filtering by event type
     */
    public function scopeEvent($query, $event)
    {
        return $query->where('event', $event);
    }

    /**
     * Scope for filtering by model type
     */
    public function scopeForModel($query, $modelType)
    {
        return $query->where('auditable_type', $modelType);
    }

    /**
     * Scope for filtering by user
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope for recent logs
     */
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }

    /**
     * Get formatted event name
     */
    public function getFormattedEventAttribute(): string
    {
        return match($this->event) {
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'restored' => 'Restored',
            default => ucfirst($this->event)
        };
    }

    /**
     * Get the number of changes made
     */
    public function getChangesCountAttribute(): int
    {
        return count($this->changed_fields ?? []);
    }

    /**
     * Check if specific field was changed
     */
    public function wasFieldChanged(string $field): bool
    {
        return in_array($field, $this->changed_fields ?? []);
    }

    /**
     * Get old value for specific field
     */
    public function getOldValue(string $field): mixed
    {
        return $this->old_values[$field] ?? null;
    }

    /**
     * Get new value for specific field
     */
    public function getNewValue(string $field): mixed
    {
        return $this->new_values[$field] ?? null;
    }

    /**
     * Get formatted change summary
     */
    public function getChangeSummaryAttribute(): string
    {
        if ($this->event === 'created') {
            return 'Record created';
        }

        if ($this->event === 'deleted') {
            return 'Record deleted';
        }

        if ($this->event === 'restored') {
            return 'Record restored';
        }

        $changes = $this->changed_fields ?? [];
        $count = count($changes);
        
        if ($count === 0) {
            return 'No changes detected';
        }

        if ($count === 1) {
            return "Updated {$changes[0]}";
        }

        return "Updated {$count} fields: " . implode(', ', array_slice($changes, 0, 3)) . 
               ($count > 3 ? '...' : '');
    }
}
