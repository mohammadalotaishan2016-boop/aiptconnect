<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiRequirment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'Requirements', 'country_id', 'procedure_id', 'added_by', 'approval_status', 'approved_by', 'disapproval_reason', 'approved_at'
    ];

    public function approvedByUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiRequirmentFactory::new();
    }
    
    /**
     * Get the country for this requirement
     */
    public function country()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\LiCountry::class, 'country_id');
    }
    
    /**
     * Get the procedure for this requirement
     */
    public function procedure()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\LiProcedure::class, 'procedure_id');
    }
    
    /**
     * Get the user who added this requirement
     */
    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }
}
