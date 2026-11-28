<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POADurationType extends Model
{
    protected $table = 'poa_duration_types';

    protected $fillable = [
        'code', 'label_en', 'label_ar', 'text_en', 'text_ar',
        'requires_years', 'sort_order',
    ];

    protected $casts = ['requires_years' => 'boolean'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
