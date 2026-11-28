<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class StepLog extends Model
{
    protected $table = 'pt_step_logs';

    protected $fillable = [
        'country_detail_id',
        'old_methode_id',
        'new_methode_id',
        'old_procedure_id',
        'new_procedure_id',
        'changed_by',
    ];

    public function countryDetail()
    {
        return $this->belongsTo(PtCountryDetailsTkt::class, 'country_detail_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldMethod()
    {
        return $this->belongsTo(ptMethodDeadlineFks::class, 'old_methode_id'); // This is actually pt_methodes table
    }
}
