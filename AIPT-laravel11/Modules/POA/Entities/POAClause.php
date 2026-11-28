<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POAClause extends Model
{
    protected $table = 'poa_clauses';

    protected $fillable = [
        'clause_key', 'type_id', 'country_id',
        'content_en', 'content_ar', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function type()
    {
        return $this->belongsTo(POAType::class, 'type_id');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
