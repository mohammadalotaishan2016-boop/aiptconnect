<?php

namespace Modules\ClientPortal\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;

class PortalClientNote extends Model
{
    use SoftDeletes;

    protected $table = 'portal_client_notes';

    protected $fillable = [
        'portal_client_id',
        'related_type',
        'related_id',
        'note',
        'visibility',
        'priority',
        'is_resolved',
        'resolved_at',
        'created_by_type',
        'created_by',
        'resolved_by',
        'attachments',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
        'attachments' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the portal client
     */
    public function portalClient()
    {
        return $this->belongsTo(PortalClient::class, 'portal_client_id');
    }

    /**
     * Get the staff user who resolved this note
     */
    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Get the creator (can be staff or client)
     */
    public function getCreatorAttribute()
    {
        if ($this->created_by_type === 'staff') {
            return User::find($this->created_by);
        } else {
            return PortalClient::find($this->created_by);
        }
    }

    /**
     * Get the related item
     */
    public function getRelatedItem()
    {
        if (!$this->related_id) {
            return null;
        }

        switch ($this->related_type) {
            case 'trademark':
                return \App\Models\TradeMarkTicket::find($this->related_id);
            case 'patent':
                return \Modules\Patent\Entities\PatentTicket::find($this->related_id);
            case 'litigation_case':
                return \Modules\Litigation\Entities\LiCases::find($this->related_id);
            case 'request':
                return \Modules\Litigation\Entities\LiRequests::find($this->related_id);
            default:
                return null;
        }
    }

    /**
     * Scopes
     */
    public function scopeUnresolved($query)
    {
        return $query->where('is_resolved', false);
    }

    public function scopeResolved($query)
    {
        return $query->where('is_resolved', true);
    }

    public function scopeForType($query, $type)
    {
        return $query->where('related_type', $type);
    }

    public function scopeForItem($query, $type, $id)
    {
        return $query->where('related_type', $type)
            ->where('related_id', $id);
    }

    public function scopeVisibleToClient($query)
    {
        return $query->whereIn('visibility', ['client', 'both']);
    }

    public function scopeVisibleToStaff($query)
    {
        return $query->whereIn('visibility', ['staff', 'both']);
    }

    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['high', 'urgent']);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Mark note as resolved
     */
    public function markAsResolved($userId = null)
    {
        $this->is_resolved = true;
        $this->resolved_at = now();
        $this->resolved_by = $userId ?? auth()->id();
        $this->save();
    }

    /**
     * Mark note as unresolved
     */
    public function markAsUnresolved()
    {
        $this->is_resolved = false;
        $this->resolved_at = null;
        $this->resolved_by = null;
        $this->save();
    }

    /**
     * Add attachment
     */
    public function addAttachment($filePath, $fileName, $fileType)
    {
        $attachments = $this->attachments ?? [];
        $attachments[] = [
            'path' => $filePath,
            'name' => $fileName,
            'type' => $fileType,
            'uploaded_at' => now()->toDateTimeString(),
        ];
        $this->attachments = $attachments;
        $this->save();
    }
}

