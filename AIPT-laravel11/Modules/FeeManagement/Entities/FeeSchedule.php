<?php

namespace Modules\FeeManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeSchedule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'category_id',
        'schedule_type',
        'client_id',
        'valid_from',
        'valid_to',
        'is_active',
        'priority',
        'conditions',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_active' => 'boolean',
        'priority' => 'integer',
        'conditions' => 'array',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = ['is_current', 'is_future'];

    /**
     * Get the category that owns the fee schedule.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'category_id');
    }

    /**
     * Get the client that owns the fee schedule (for client-specific schedules).
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(\Modules\Accounting\Entities\Client::class, 'client_id');
    }

    /**
     * Get the user who approved this schedule.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    /**
     * Get the user who created this schedule.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated this schedule.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Get the schedule items for this schedule.
     */
    public function items(): HasMany
    {
        return $this->hasMany(FeeScheduleItem::class, 'schedule_id');
    }

    /**
     * Get fee applications using this schedule.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(FeeApplication::class, 'schedule_id');
    }

    /**
     * Check if the schedule is currently valid.
     */
    public function getIsCurrentAttribute()
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        $isAfterStart = $now->greaterThanOrEqualTo($this->valid_from);
        $isBeforeEnd = !$this->valid_to || $now->lessThanOrEqualTo($this->valid_to);

        return $isAfterStart && $isBeforeEnd;
    }

    /**
     * Check if the schedule is for future implementation.
     */
    public function getIsFutureAttribute()
    {
        return $this->is_active && now()->lessThan($this->valid_from);
    }

    /**
     * Scope a query to only include active schedules.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include current schedules.
     */
    public function scopeCurrent($query)
    {
        return $query->where('is_active', true)
            ->whereDate('valid_from', '<=', now())
            ->where(function($query) {
                $query->whereNull('valid_to')
                      ->orWhereDate('valid_to', '>=', now());
            });
    }

    /**
     * Scope a query to filter by schedule type.
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('schedule_type', $type);
    }

    /**
     * Scope a query to filter by client.
     */
    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    /**
     * Scope a query to order by priority.
     */
    public function scopeByPriority($query)
    {
        return $query->orderByDesc('priority')->orderBy('name');
    }

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Modules\FeeManagement\Database\factories\FeeScheduleFactory::new();
    }
}

