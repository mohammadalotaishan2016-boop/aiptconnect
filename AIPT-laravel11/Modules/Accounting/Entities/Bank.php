<?php

namespace Modules\Accounting\Entities;

use App\Models\Country;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bank extends Model
{
    use SoftDeletes;

    protected $table = 'acc_banks';

    protected $fillable = [
        'name',
        'country_id',
        'swift_code',
        'currency',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relations
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function invoicePayments()
    {
        return $this->hasMany(InvoicePayment::class, 'bank_id');
    }
}