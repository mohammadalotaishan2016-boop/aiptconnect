<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiRequestMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id',
        'sender_type',
        'sender_id',
        'message',
    ];
}



