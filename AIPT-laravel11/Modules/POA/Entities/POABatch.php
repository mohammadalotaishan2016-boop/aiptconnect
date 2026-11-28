<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POABatch extends Model
{
    protected $table = 'poa_batches';

    protected $fillable = [
        'reference',
        'applicant_name', 'applicant_name_ar',
        'applicant_address', 'applicant_address_ar',
        'representative_name', 'representative_title',
        'source_module', 'applicant_id', 'client_id', 'created_by',
    ];

    public function items()
    {
        return $this->hasMany(POABatchItem::class, 'batch_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public static function generateReference(): string
    {
        return 'POA-SET-'.strtoupper(uniqid()).'-'.now()->format('Ymd');
    }
}
