<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TypeClient extends Model
{
    use HasFactory;
    protected $table = 'li_client_types';
    protected $fillable = [
        'type_client_name',
    ];
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\TypeClientFactory::new();
    }

}
