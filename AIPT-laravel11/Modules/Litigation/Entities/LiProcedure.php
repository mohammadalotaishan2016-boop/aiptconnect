<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiProcedure extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'procedure_name','methode_id','added_by'
    ];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiProcedureFactory::new();
    }
    
    /**
     * Get the method/status for this procedure
     */
    public function methode()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\LiMethode::class, 'methode_id');
    }
    
    /**
     * Get the user who added this procedure
     */
    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function cases()
    {
        return $this->hasMany(LiCases::class, 'procedure_id');
    }
}
