<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiAssociate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['associate_name','country_id','added_by'];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiAssociateFactory::new();
    }
    
    /**
     * Get the country for this associate
     */
    public function country()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\LiCountry::class, 'country_id');
    }
    
    /**
     * Get the user who added this associate
     */
    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function cases()
    {
        return $this->hasMany(LiCases::class, 'associate_id');
    }
}
