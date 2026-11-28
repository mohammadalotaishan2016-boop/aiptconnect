<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Country extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Modules\Patent\Database\Factories\CountryFactory::new();
    }
    protected $table = 'pt_countries';
    
    protected $fillable = [
        'name',
        'code'
    ];

    public function annualFeeRules(): HasMany
    {
        return $this->hasMany(AnnualFeeRule::class, 'country_id');
    }

    public function annualFeeDeadlines(): HasMany
    {
        return $this->hasMany(AnnualFeeDeadline::class, 'country_id');
    }
}
