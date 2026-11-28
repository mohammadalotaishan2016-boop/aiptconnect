<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeadlineDatesMessages extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'predate','date','current_status','noti_to','client_id','associate_id',
        'methode_id','country_id','applicant_id','related_TKT','added_by'
    ];
}
