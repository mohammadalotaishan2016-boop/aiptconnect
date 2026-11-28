<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;

class Associate extends Model
{
    protected $table = 'pt_associates';
    
    protected $fillable = [
        'associate_name',
        'email',
        'country_id',
        'added_by'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the associate name attribute.
     */
    public function getNameAttribute()
    {
        return $this->associate_name;
    }
}
