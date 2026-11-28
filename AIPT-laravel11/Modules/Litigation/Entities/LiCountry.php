<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiCountry extends Model
{
    use HasFactory;

    protected $fillable = ['name','code'];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiCountryFactory::new();
    }

    public function cases()
    {
        return $this->hasMany(LiCases::class, 'country_id');
    }
}
