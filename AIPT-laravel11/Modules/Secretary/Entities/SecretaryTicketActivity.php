<?php

namespace Modules\Secretary\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SecretaryTicketActivity extends Model
{
    use HasFactory;

    protected $table = 'sec_ticket_activities';

    protected $fillable = [
        'ticket_id',
        'action',
        'description',
        'old_values',
        'new_values',
        'performed_by'
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array'
    ];

    // Relationships
    public function ticket()
    {
        return $this->belongsTo(SecretaryTicket::class, 'ticket_id');
    }

    public function performer()
    {
        return $this->belongsTo(\App\Models\User::class, 'performed_by');
    }

    // Scopes
    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByPerformer($query, $userId)
    {
        return $query->where('performed_by', $userId);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }
}
