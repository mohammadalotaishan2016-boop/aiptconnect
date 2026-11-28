<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IssuerBranch extends Model
{
    protected $table = 'acc_issuer_branches';

    protected $fillable = [
        'name',
        'code',
        'description',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'issuer_branch_id');
    }
}
