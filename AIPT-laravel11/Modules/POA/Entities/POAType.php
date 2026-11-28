<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POAType extends Model
{
    protected $table = 'poa_types';

    protected $fillable = ['code', 'name_en', 'name_ar', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function templates()
    {
        return $this->hasMany(POATemplate::class, 'type_id');
    }

    public function documents()
    {
        return $this->hasMany(POADocument::class, 'type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
