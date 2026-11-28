<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\Auditable;

class Branch extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $table = 'hr_branches';

    protected $fillable = [
        'name',
        'code',
        'description',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'phone',
        'email',
        'manager_name',
        'manager_email',
        'manager_phone',
        'opening_time',
        'closing_time',
        'working_days',
        'latitude',
        'longitude',
        'is_active',
        'is_head_office',
        'sort_order',
    ];

    protected $casts = [
        'working_days' => 'array',
        'is_active' => 'boolean',
        'is_head_office' => 'boolean',
        'opening_time' => 'datetime:H:i',
        'closing_time' => 'datetime:H:i',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    /**
     * Get employees assigned to this branch
     */
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Get active employees assigned to this branch
     */
    public function activeEmployees()
    {
        return $this->hasMany(Employee::class)->where('employment_status', 'active');
    }

    /**
     * Get departments in this branch
     */
    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Scope for active branches
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for head office
     */
    public function scopeHeadOffice($query)
    {
        return $query->where('is_head_office', true);
    }

    /**
     * Get full address
     */
    public function getFullAddressAttribute()
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->state,
            $this->country,
            $this->postal_code,
        ]);

        return implode(', ', $parts);
    }

    /**
     * Get working days as formatted string
     */
    public function getWorkingDaysStringAttribute()
    {
        if (!$this->working_days) {
            return 'Not set';
        }

        $days = array_map('ucfirst', $this->working_days);
        return implode(', ', $days);
    }

    /**
     * Get operating hours
     */
    public function getOperatingHoursAttribute()
    {
        if (!$this->opening_time || !$this->closing_time) {
            return 'Not set';
        }

        return $this->opening_time->format('H:i') . ' - ' . $this->closing_time->format('H:i');
    }

    /**
     * Get coordinates for maps
     */
    public function getCoordinatesAttribute()
    {
        if ($this->latitude && $this->longitude) {
            return [
                'lat' => (float) $this->latitude,
                'lng' => (float) $this->longitude,
            ];
        }

        return null;
    }

    /**
     * Check if branch is open now
     */
    public function isOpenNow()
    {
        if (!$this->opening_time || !$this->closing_time) {
            return false;
        }

        $now = now();
        $currentDay = strtolower($now->format('l'));
        
        if (!in_array($currentDay, $this->working_days ?? [])) {
            return false;
        }

        $openingTime = $this->opening_time->format('H:i');
        $closingTime = $this->closing_time->format('H:i');
        $currentTime = $now->format('H:i');

        return $currentTime >= $openingTime && $currentTime <= $closingTime;
    }

    /**
     * Get employee count
     */
    public function getEmployeeCountAttribute()
    {
        return $this->employees()->count();
    }

    /**
     * Get active employee count
     */
    public function getActiveEmployeeCountAttribute()
    {
        return $this->activeEmployees()->count();
    }
}