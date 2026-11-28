<?php

namespace App\Models;

use App\Models\Concerns\HasIdentityCode;
use App\Support\IdentityMasker;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Applicant extends Model
{
    use HasFactory, SoftDeletes, HasIdentityCode;
    
    protected $fillable = [
        'name', 'name_en', 'name_ar', 'address_en', 'address_ar',
        'code', 'country_id', 'added_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (Applicant $applicant) {
            if ($applicant->name_en || $applicant->name_ar) {
                $applicant->name = $applicant->name_en ?: $applicant->name_ar;
            }
        });
    }

    public function identityType(): string
    {
        return IdentityMasker::TYPE_APPLICANT;
    }

    public function identityNameColumn(): string
    {
        return 'name';
    }

    /**
     * Get the country that owns the applicant.
     */
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get the user who added the applicant.
     */
    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Get the trademark tickets for the applicant.
     */
    public function tradeMarkTickets()
    {
        return $this->hasMany(TradeMarkTicket::class);
    }

    /**
     * Get the patent tickets for the applicant.
     */
    public function patentTickets()
    {
        return $this->hasMany(PatentTicket::class);
    }
}
