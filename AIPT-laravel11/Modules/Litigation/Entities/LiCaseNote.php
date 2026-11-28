<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiCaseNote extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'li_case_note';

    protected $fillable = [
        'case_id', 'attorney_id', 'note','added_by'
    ];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiCaseNoteFactory::new();
    }

    public function case()
    {
        return $this->belongsTo(LiCases::class, 'case_id');
    }
}
