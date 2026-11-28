<?php

namespace App\Models;

use App\Models\Concerns\HasIdentityCode;
use App\Support\IdentityMasker;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes, HasIdentityCode;
    
    protected $fillable = [
        'client_name','code','country_id','type_clients_id','added_by','associate_id','img_path','following',
    ];

    public function identityType(): string
    {
        return IdentityMasker::TYPE_CLIENT;
    }

    public function identityNameColumn(): string
    {
        return 'client_name';
    }

    /**
     * Get the trademark tickets for the client.
     */
    public function tradeMarkTickets()
    {
        return $this->hasMany(TradeMarkTicket::class);
    }

    /**
     * Get the country that owns the client.
     */
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get the type client that owns the client.
     */
    public function typeClient()
    {
        return $this->belongsTo(TypeClient::class, 'type_clients_id');
    }

    /**
     * Get the user who added the client.
     */
    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Get the associate that owns the client.
     */
    public function associate()
    {
        return $this->belongsTo(Associate::class);
    }
}