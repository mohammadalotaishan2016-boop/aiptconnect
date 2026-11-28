<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiOpponentTrademarkHistory extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'li_opponent_trademark_histories';

    protected $fillable = [
        'opponent_trademark_id',
        'type',
        'status',
        'comment',
        'file_path',
        'added_by',
    ];

    public function opponentTrademark()
    {
        return $this->belongsTo(LiOpponentTrademark::class, 'opponent_trademark_id');
    }

    public function author()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }
}

