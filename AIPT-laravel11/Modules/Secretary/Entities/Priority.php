<?php

namespace Modules\Secretary\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Priority extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'color',
        'response_time_hours',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'response_time_hours' => 'integer',
        'sort_order' => 'integer'
    ];

    /**
     * Get the color badge class
     */
    public function getColorBadgeAttribute()
    {
        return 'badge-' . $this->color;
    }

    /**
     * Get formatted response time
     */
    public function getFormattedResponseTimeAttribute()
    {
        if ($this->response_time_hours < 24) {
            return $this->response_time_hours . ' hours';
        } else {
            $days = floor($this->response_time_hours / 24);
            $hours = $this->response_time_hours % 24;
            return $days . ' day' . ($days > 1 ? 's' : '') . 
                   ($hours > 0 ? ' ' . $hours . ' hour' . ($hours > 1 ? 's' : '') : '');
        }
    }

    /**
     * Scope for active priorities
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordered priorities
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Relationship with tickets
     * Note: This is a custom relationship since tickets use enum priority instead of foreign key
     */
    public function tickets()
    {
        // Since tickets use enum priority instead of foreign key, we'll return an empty collection
        // This prevents the relationship from being used in queries that expect foreign keys
        return collect();
    }
    
    /**
     * Check if priority is being used by any tickets
     */
    public function isUsedByTickets()
    {
        // Check if any tickets are using this priority name in their enum field
        return \Modules\Secretary\Entities\SecretaryTicket::where('priority', $this->name)->exists();
    }
}