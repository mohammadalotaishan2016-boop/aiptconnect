<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiOpponentTrademark extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'li_opponent_trademarks';

    protected $fillable = [
        'reference',
        'opponent_name',
        'opponent_representative',
        'case_id',
        'client_id',
        'associate_id',
        'methode_id',
        'procedure_id',
        'country_id',
        'assigned_to',
        'class',
        'filing_no',
        'filing_date',
        'next_hearing_date',
        'renewal_date',
        'status_note',
        'logo_path',
        'folder_path',
        'document_link',
        'related_trademark_id',
        'description',
        'client_comments',
        'meta',
    ];

    protected $casts = [
        'filing_date'        => 'date',
        'next_hearing_date'  => 'date',
        'renewal_date'       => 'date',
        'meta'               => 'array',
    ];

    public function case()
    {
        return $this->belongsTo(LiCases::class, 'case_id');
    }

    public function client()
    {
        return $this->belongsTo(LiClient::class, 'client_id');
    }

    public function associate()
    {
        return $this->belongsTo(LiAssociate::class, 'associate_id');
    }

    public function methode()
    {
        return $this->belongsTo(LiMethode::class, 'methode_id');
    }

    public function procedure()
    {
        return $this->belongsTo(LiProcedure::class, 'procedure_id');
    }

    public function country()
    {
        return $this->belongsTo(LiCountry::class, 'country_id');
    }

    public function assignee()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_to');
    }

    public function relatedTrademark()
    {
        return $this->belongsTo(\App\Models\TradeMarkTicket::class, 'related_trademark_id');
    }

    public function histories()
    {
        return $this->hasMany(LiOpponentTrademarkHistory::class, 'opponent_trademark_id');
    }
}

