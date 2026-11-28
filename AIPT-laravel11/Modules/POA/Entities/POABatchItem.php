<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POABatchItem extends Model
{
    protected $table = 'poa_batch_items';

    protected $fillable = [
        'batch_id', 'country_id', 'type_id', 'document_id',
    ];

    public function batch()
    {
        return $this->belongsTo(POABatch::class, 'batch_id');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function type()
    {
        return $this->belongsTo(POAType::class, 'type_id');
    }

    public function document()
    {
        return $this->belongsTo(POADocument::class, 'document_id');
    }
}
