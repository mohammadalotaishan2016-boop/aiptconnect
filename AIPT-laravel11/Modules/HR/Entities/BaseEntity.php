<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

/**
 * Base Entity Class for HR Module
 * 
 * This class provides common functionality for all HR entities including:
 * - Auditing and logging
 * - Caching strategies
 * - Soft deletes
 * - Common scopes and accessors
 * - Performance monitoring
 * - Security features
 */
abstract class BaseEntity extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The attributes that should be encrypted.
     */
    protected $encrypted = [];

    /**
     * The attributes that should be cached.
     */
    protected $cached = [];

    /**
     * Cache TTL in minutes
     */
    protected $cacheTtl = 60;

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        // Global scopes
        static::addGlobalScope('active', function ($query) {
            if (method_exists(static::class, 'scopeActive')) {
                $query->active();
            }
        });

        // Model events
        static::creating(function ($model) {
            $model->setCreatedBy();
            $model->setTimestamps();
        });

        static::updating(function ($model) {
            $model->setUpdatedBy();
            $model->setTimestamps();
        });

        static::deleting(function ($model) {
            $model->setDeletedBy();
        });

        static::restored(function ($model) {
            $model->setRestoredBy();
        });

        // Cache management - temporarily disabled due to cache tagging issues
        // static::saved(function ($model) {
        //     $model->clearRelatedCache();
        // });

        // static::deleted(function ($model) {
        //     $model->clearRelatedCache();
        // });
    }

    /**
     * Set created by user
     */
    protected function setCreatedBy(): void
    {
        if (Auth::check() && $this->isFillable('created_by')) {
            $this->created_by = Auth::id();
        }
    }

    /**
     * Set updated by user
     */
    protected function setUpdatedBy(): void
    {
        if (Auth::check() && $this->isFillable('updated_by')) {
            $this->updated_by = Auth::id();
        }
    }

    /**
     * Set deleted by user
     */
    protected function setDeletedBy(): void
    {
        if (Auth::check() && $this->isFillable('deleted_by')) {
            $this->deleted_by = Auth::id();
        }
    }

    /**
     * Set restored by user
     */
    protected function setRestoredBy(): void
    {
        if (Auth::check() && $this->isFillable('restored_by')) {
            $this->restored_by = Auth::id();
        }
    }

    /**
     * Set timestamps
     */
    protected function setTimestamps(): void
    {
        $now = Carbon::now();
        
        if ($this->isFillable('created_at') && !$this->created_at) {
            $this->created_at = $now;
        }
        
        if ($this->isFillable('updated_at')) {
            $this->updated_at = $now;
        }
    }

    /**
     * Clear related cache
     */
    protected function clearRelatedCache(): void
    {
        // Temporarily disabled due to cache tagging issues
        // if (config('hr.performance.cache_enabled')) {
        //     $cacheTags = $this->getCacheTags();
        //     Cache::tags($cacheTags)->flush();
        // }
    }

    /**
     * Get cache tags for this entity
     */
    protected function getCacheTags(): array
    {
        return [
            'hr',
            $this->getTable(),
            'entity_' . $this->id,
        ];
    }

    /**
     * Get cached attribute
     */
    public function getCachedAttribute(string $key, $default = null)
    {
        // Temporarily disabled due to cache tagging issues
        return $this->getAttribute($key) ?? $default;
        
        // if (!config('hr.performance.cache_enabled')) {
        //     return $this->getAttribute($key) ?? $default;
        // }

        // $cacheKey = $this->getCacheKey($key);
        // $cacheTags = $this->getCacheTags();

        // return Cache::tags($cacheTags)->remember($cacheKey, $this->cacheTtl * 60, function () use ($key, $default) {
        //     return $this->getAttribute($key) ?? $default;
        // });
    }

    /**
     * Get cache key for attribute
     */
    protected function getCacheKey(string $key): string
    {
        return "{$this->getTable()}_{$this->id}_{$key}";
    }

    /**
     * Scope for active records
     */
    public function scopeActive($query)
    {
        if ($this->isFillable('is_active')) {
            return $query->where('is_active', true);
        }
        return $query;
    }

    /**
     * Scope for recent records
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', Carbon::now()->subDays((int) $days));
    }

    /**
     * Scope for this year
     */
    public function scopeThisYear($query)
    {
        return $query->whereYear('created_at', Carbon::now()->year);
    }

    /**
     * Scope for this month
     */
    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', Carbon::now()->month)
                    ->whereYear('created_at', Carbon::now()->year);
    }

    /**
     * Scope for created by user
     */
    public function scopeCreatedBy($query, $userId)
    {
        if ($this->isFillable('created_by')) {
            return $query->where('created_by', $userId);
        }
        return $query;
    }

    /**
     * Scope for updated by user
     */
    public function scopeUpdatedBy($query, $userId)
    {
        if ($this->isFillable('updated_by')) {
            return $query->where('updated_by', $userId);
        }
        return $query;
    }

    /**
     * Get formatted created date
     */
    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at ? $this->created_at->format(config('hr.localization.date_format', 'Y-m-d')) : 'N/A';
    }

    /**
     * Get formatted updated date
     */
    public function getFormattedUpdatedAtAttribute(): string
    {
        return $this->updated_at ? $this->updated_at->format(config('hr.localization.date_format', 'Y-m-d')) : 'N/A';
    }

    /**
     * Get human readable created date
     */
    public function getHumanCreatedAtAttribute(): string
    {
        return $this->created_at ? $this->created_at->diffForHumans() : 'N/A';
    }

    /**
     * Get human readable updated date
     */
    public function getHumanUpdatedAtAttribute(): string
    {
        return $this->updated_at ? $this->updated_at->diffForHumans() : 'N/A';
    }

    /**
     * Check if record is new
     */
    public function getIsNewAttribute(): bool
    {
        return $this->created_at && (int) $this->created_at->diffInDays(Carbon::now(), true) <= 7;
    }

    /**
     * Check if record was recently updated
     */
    public function getIsRecentlyUpdatedAttribute(): bool
    {
        return $this->updated_at && (int) $this->updated_at->diffInDays(Carbon::now(), true) <= 3;
    }

    /**
     * Get status badge HTML
     */
    public function getStatusBadgeAttribute(): string
    {
        if (!$this->isFillable('status')) {
            return '';
        }

        $status = $this->status ?? 'unknown';
        $badgeClass = $this->getStatusBadgeClass($status);

        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst((string) $status)) . '</span>';
    }

    /**
     * Get status badge CSS class
     */
    protected function getStatusBadgeClass(string $status): string
    {
        return match($status) {
            'active', 'approved', 'completed', 'success' => 'bg-success',
            'pending', 'draft', 'in_progress' => 'bg-warning',
            'inactive', 'rejected', 'cancelled', 'failed' => 'bg-danger',
            'suspended', 'on_hold' => 'bg-secondary',
            default => 'bg-info',
        };
    }

    /**
     * Convert to array for HR system
     */
    public function toHRArray(): array
    {
        $array = $this->toArray();
        
        // Add computed attributes
        $array['is_new'] = $this->is_new;
        $array['is_recently_updated'] = $this->is_recently_updated;
        $array['formatted_created_at'] = $this->formatted_created_at;
        $array['formatted_updated_at'] = $this->formatted_updated_at;
        $array['human_created_at'] = $this->human_created_at;
        $array['human_updated_at'] = $this->human_updated_at;
        $array['status_badge'] = $this->status_badge;
        
        return $array;
    }

    /**
     * Get entity summary
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name ?? $this->id,
            'status' => $this->status ?? 'unknown',
            'created_at' => $this->formatted_created_at,
            'updated_at' => $this->formatted_updated_at,
            'is_new' => $this->is_new,
        ];
    }

    /**
     * Log activity
     */
    public function logActivity(string $action, array $context = []): void
    {
        if (config('hr.audit.enabled', true)) {
            Log::channel('hr')->info("Entity activity: {$action}", [
                'entity' => get_class($this),
                'entity_id' => $this->id,
                'action' => $action,
                'user_id' => Auth::id(),
                'context' => $context,
                'timestamp' => Carbon::now()->toISOString(),
            ]);
        }
    }

    /**
     * Check if user can perform action
     */
    public function canUser(string $action, $user = null): bool
    {
        $user = $user ?? Auth::user();
        
        if (!$user) {
            return false;
        }

        $policy = Gate::getPolicyFor($this);
        
        if ($policy && method_exists($policy, $action)) {
            return $user->can($action, $this);
        }

        // Fallback to basic permissions
        return $user->hasRole(['admin', 'hr_manager']) || $user->id === $this->created_by;
    }

    /**
     * Get validation rules
     */
    public static function getValidationRules(string $action = 'create'): array
    {
        return [];
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [];
    }

    /**
     * Perform validation
     */
    public function validate(array $data, string $action = 'create'): array
    {
        $rules = static::getValidationRules($action);
        $messages = static::getValidationMessages();
        $attributes = static::getValidationAttributes();

        return validator($data, $rules, $messages, $attributes)->validate();
    }

    /**
     * Get entity type
     */
    public function getEntityType(): string
    {
        return class_basename($this);
    }

    /**
     * Get entity URL
     */
    public function getEntityUrl(): string
    {
        $routeName = 'hr.' . strtolower($this->getEntityType()) . 's.show';
        return route($routeName, $this->id);
    }

    /**
     * Get entity edit URL
     */
    public function getEntityEditUrl(): string
    {
        $routeName = 'hr.' . strtolower($this->getEntityType()) . 's.edit';
        return route($routeName, $this->id);
    }

    /**
     * Get entity delete URL
     */
    public function getEntityDeleteUrl(): string
    {
        $routeName = 'hr.' . strtolower($this->getEntityType()) . 's.destroy';
        return route($routeName, $this->id);
    }
}
