<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class TradeMarkTicket extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'client_id', 'added_by', 'associate_id', 'methode_id', 'assigned_to', 'country_id' ,'class', 'procedure_id','applicant_id',
        'clientref', 'aiptref', 'register_no', 'trademark_name', 'renewal_date', 'img_paths', 'folder_path', 'related_TKT',
        'filing_date','filing_no','imageexport', 'client_comments', 'approval_status', 'approved_by', 'approved_at',
        'verified_by', 'verified_at'
    ];
    
    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'deleted_at' => 'datetime',
        'approved_at' => 'datetime',
        'verified_at' => 'datetime',
    ];
    
    public function getIsAdminAttribute()
    {
        return $this->where('id', 1)->exists();
    }
    public function MethodeTM()
    {
        return $this->belongsTo(Methode::class, 'methode_id');
    }

    /**
     * Same logo URL as the staff trademark show page.
     * Prefer the file that exists, otherwise /public/TradeMarksLogo/{filename}.
     */
    public function getLogoUrlAttribute(): ?string
    {
        $name = ltrim(basename(str_replace('\\', '/', trim((string) $this->img_paths))), '/');
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }

        if (is_file(public_path('public/TradeMarksLogo/' . $name))) {
            return '/public/TradeMarksLogo/' . $name;
        }

        if (is_file(public_path('TradeMarksLogo/' . $name))) {
            return '/TradeMarksLogo/' . $name;
        }

        return '/public/TradeMarksLogo/' . $name;
    }
}