<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiClient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_name','email','country_id','type_clients_id','added_by'
    ];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiClientFactory::new();
    }
    
    /**
     * Get the country for this client
     */
    public function country()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\LiCountry::class, 'country_id');
    }
    
    /**
     * Get the client type
     */
    public function clientType()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\TypeClient::class, 'type_clients_id');
    }
    
    /**
     * Get the user who added this client
     */
    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function cases()
    {
        return $this->hasMany(LiCases::class, 'client_id');
    }
}
