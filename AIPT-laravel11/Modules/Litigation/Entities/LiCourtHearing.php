<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiCourtHearing extends Model
{
  
    use HasFactory;

    protected $fillable = [
        'case_id', 'hearing_date', 'court_name',
        'judge_name', 'status', 'notes', 'completed_at', 'completed_by'
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiCourtHearingFactory::new();
    }

    public function case()
    {
        return $this->belongsTo(LiCases::class, 'case_id');
    }
}
