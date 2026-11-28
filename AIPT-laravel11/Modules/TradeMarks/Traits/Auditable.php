<?php

namespace Modules\TradeMarks\Traits;

use Modules\TradeMarks\Observers\TrademarkAuditObserver;

/**
 * Auditable Trait
 * 
 * Add this trait to any model that should be automatically audited
 * 
 * Usage:
 * class YourModel extends Model {
 *     use Auditable;
 * }
 */
trait Auditable
{
    /**
     * Boot the trait
     */
    public static function bootAuditable()
    {
        static::observe(TrademarkAuditObserver::class);
    }

    /**
     * Get all audit logs for this model instance
     */
    public function auditLogs()
    {
        return $this->morphMany('App\Models\AuditLog', 'auditable')
                    ->orderBy('created_at', 'desc');
    }

    /**
     * Get recent audit logs
     */
    public function recentAuditLogs($limit = 10)
    {
        return $this->auditLogs()->limit($limit)->get();
    }

    /**
     * Get audit logs by event type
     */
    public function auditLogsByEvent($event)
    {
        return $this->auditLogs()->where('event', $event)->get();
    }
}






