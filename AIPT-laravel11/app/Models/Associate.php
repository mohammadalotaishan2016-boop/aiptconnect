<?php

namespace App\Models;

use App\Models\Concerns\HasIdentityCode;
use App\Support\IdentityMasker;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Associate extends Model
{
    use HasFactory, SoftDeletes, HasIdentityCode;
    
    protected $fillable = [
        'associate_name','code','img_path','country_id','added_by'
    ];

    public function identityType(): string
    {
        return IdentityMasker::TYPE_ASSOCIATE;
    }

    public function identityNameColumn(): string
    {
        return 'associate_name';
    }

    /**
     * Get the country that owns the associate.
     */
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get the user who added the associate.
     */
    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Get the clients for the associate.
     */
    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    /**
     * Get the trademark tickets for the associate.
     */
    public function tradeMarkTickets()
    {
        return $this->hasMany(TradeMarkTicket::class);
    }

    /**
     * Get the patent tickets for the associate.
     */
    public function patentTickets()
    {
        return $this->hasMany(PatentTicket::class);
    }
}  