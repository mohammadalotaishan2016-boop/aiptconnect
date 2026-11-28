<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POACountryRoute extends Model
{
    protected $table = 'poa_country_routes';

    protected $fillable = ['country_id', 'type_id'];

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function type()
    {
        return $this->belongsTo(POAType::class, 'type_id');
    }
}
