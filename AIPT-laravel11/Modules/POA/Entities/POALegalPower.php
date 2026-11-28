<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POALegalPower extends Model
{
    protected $table = 'poa_legal_powers';

    protected $fillable = ['code', 'label_en', 'label_ar', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function documents()
    {
        return $this->belongsToMany(
            POADocument::class,
            'poa_document_legal_powers',
            'legal_power_id',
            'document_id'
        );
    }
}
