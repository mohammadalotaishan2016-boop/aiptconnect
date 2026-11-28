<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PatentTicket extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Modules\Patent\Database\Factories\PatentTicketFactory::new();
    }
    protected $table = 'pt_patent_tkts';
    
    protected $fillable = [
        'application_status',
        'service_type_id',
        'client_ref',
        'aipt_ref',
        'application_title',
        'pct_no',
        'pct_date',
        'annual_fees',
        'next_annual_fee_date',
        'annual_fee_year',
        'annual_fee_status',
        'total_annual_fees_paid',
        'last_annual_fee_paid_date',
        'associate_id',
        'procedure_id',
        'methode_id',
        'attachment',
        'added_by'
    ];

    protected $casts = [
        'pct_date' => 'date',
        'next_annual_fee_date' => 'date',
        'last_annual_fee_paid_date' => 'date',
        'annual_fees' => 'decimal:2',
        'total_annual_fees_paid' => 'decimal:2',
        'annual_fee_year' => 'integer'
    ];

    public function annualFeeDeadlines(): HasMany
    {
        return $this->hasMany(AnnualFeeDeadline::class, 'patent_id');
    }

    public function getNextAnnualFeeDateAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value) : null;
    }

    public function getLastAnnualFeePaidDateAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value) : null;
    }
}
