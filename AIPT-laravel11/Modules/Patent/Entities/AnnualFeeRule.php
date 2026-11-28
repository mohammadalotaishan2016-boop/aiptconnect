<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnualFeeRule extends Model
{
    protected $table = 'pt_annual_fee_rules';
    
    protected $fillable = [
        'country_id',
        'patent_type',
        'year_from',
        'year_to',
        'fee_amount',
        'currency',
        'due_date_rule',
        'grace_period_days',
        'late_fee_percentage',
        'late_fee_fixed',
        'notes',
        'is_active'
    ];

    protected $casts = [
        'fee_amount' => 'decimal:2',
        'late_fee_percentage' => 'decimal:2',
        'late_fee_fixed' => 'decimal:2',
        'is_active' => 'boolean',
        'year_from' => 'integer',
        'year_to' => 'integer',
        'grace_period_days' => 'integer'
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    /**
     * Check if this rule applies to a specific year
     */
    public function appliesToYear(int $year): bool
    {
        if ($year < $this->year_from) {
            return false;
        }
        
        if ($this->year_to && $year > $this->year_to) {
            return false;
        }
        
        return true;
    }

    /**
     * Calculate late fees for a given number of days overdue
     */
    public function calculateLateFees(int $daysOverdue): float
    {
        if ($daysOverdue <= $this->grace_period_days) {
            return 0.00;
        }

        $percentageFee = ($this->fee_amount * $this->late_fee_percentage) / 100;
        return $percentageFee + $this->late_fee_fixed;
    }
}
