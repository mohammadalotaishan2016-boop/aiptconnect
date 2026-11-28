<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessControlAllowedIp extends Model
{
    protected $table = 'access_control_allowed_ips';

    protected $fillable = [
        'ip_rule',
        'created_by',
    ];
}

