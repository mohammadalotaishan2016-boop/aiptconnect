<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Procedure extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'procedure_name', 'methode_id', 'added_by'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the methode that owns the procedure.
     */
    public function methode()
    {
        return $this->belongsTo(\App\Models\Methode::class, 'methode_id');
    }

    /**
     * Get the user who added the procedure.
     */
    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }
}
 