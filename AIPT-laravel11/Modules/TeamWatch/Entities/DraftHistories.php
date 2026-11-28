<?php

namespace Modules\TeamWatch\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DraftHistories extends Model
{
    use HasFactory;

    protected $fillable = ['type','comment','file_path','related_TKT','added_by'];
    
    protected static function newFactory()
    {
        return \Modules\TeamWatch\Database\factories\DraftHistoriesFactory::new();
    }
}
        