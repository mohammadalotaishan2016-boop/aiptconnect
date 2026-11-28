<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'pt_clients';
    
    protected $fillable = [
        'client_name',
        'email',
        'country_id',
        'type_clients_id',
        'added_by'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the client name attribute.
     */
    public function getNameAttribute()
    {
        return $this->client_name;
    }
}
