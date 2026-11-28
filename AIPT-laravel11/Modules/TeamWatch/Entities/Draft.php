<?php

namespace Modules\TeamWatch\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Draft extends Model
{
    use HasFactory;

    protected $fillable = ['status','related_TKT','publication_date','filing_date','filing_no','class','country_id_similar','img_paths','Applicant'
        ,'opposition_date','opposition_deadline'
    ];
    

    protected static function newFactory()
    {
        return \Modules\TeamWatch\Database\factories\DraftFactory::new();
    }
}
