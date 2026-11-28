<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductsRecogniser extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'products_recognisers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'class',
        'country_id',
        'en_name',
        'ar_name',
        'product_number',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'class' => 'integer',
        'country_id' => 'integer',
        'product_number' => 'string',
    ];

    /**
     * Get the country that owns the product.
     */
    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    /**
     * Scope a query to only include products of a given class.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int  $class
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfClass($query, $class)
    {
        return $query->where('class', $class);
    }

    /**
     * Scope a query to only include products from a given country.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int  $countryId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeInCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }
}
