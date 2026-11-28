<?php

namespace Modules\Secretary\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SecretaryTicketComment extends Model
{
    use HasFactory;

    protected $table = 'sec_ticket_comments';

    protected $fillable = [
        'ticket_id',
        'comment',
        'type',
        'is_internal',
        'is_visible_to_client',
        'created_by',
        'attachments'
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'is_visible_to_client' => 'boolean',
        'attachments' => 'array'
    ];

    // Relationships
    public function ticket()
    {
        return $this->belongsTo(SecretaryTicket::class, 'ticket_id');
    }

    public function author()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    // Scopes
    public function scopeInternal($query)
    {
        return $query->where('is_internal', true);
    }

    public function scopePublic($query)
    {
        return $query->where('is_internal', false);
    }

    public function scopeVisibleToClient($query)
    {
        return $query->where('is_visible_to_client', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }
}
