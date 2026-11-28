<?php
namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;

class PatentTransactionAudit extends Model
{
    protected $table = 'pt_transaction_audits';
    protected $guarded = [];
}
