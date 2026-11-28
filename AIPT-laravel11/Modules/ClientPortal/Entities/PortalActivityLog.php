<?php

namespace Modules\ClientPortal\Entities;

use Illuminate\Database\Eloquent\Model;

class PortalActivityLog extends Model
{
    protected $table = 'portal_activity_logs';

    public $timestamps = false;

    protected $fillable = [
        'portal_client_id',
        'action',
        'description',
        'related_type',
        'related_id',
        'ip_address',
        'user_agent',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the portal client
     */
    public function portalClient()
    {
        return $this->belongsTo(PortalClient::class, 'portal_client_id');
    }

    /**
     * Scopes
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }

    public function scopeForAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeForType($query, $type)
    {
        return $query->where('related_type', $type);
    }

    public function scopeLogins($query)
    {
        return $query->where('action', 'login');
    }

    public function scopeLogouts($query)
    {
        return $query->where('action', 'logout');
    }

    /**
     * Static method to log activity
     */
    public static function logActivity($portalClientId, $action, $description = null, $relatedType = null, $relatedId = null, $metadata = null)
    {
        return self::create([
            'portal_client_id' => $portalClientId,
            'action' => $action,
            'description' => $description,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}

