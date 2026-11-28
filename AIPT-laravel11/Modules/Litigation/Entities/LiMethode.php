<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiMethode extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        '_methode_name','color','department_id','added_by',
    ];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiMethodeFactory::new();
    }
    
    /**
     * Get the user who added this method
     */
    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function cases()
    {
        return $this->hasMany(LiCases::class, 'methode_id');
    }
}
