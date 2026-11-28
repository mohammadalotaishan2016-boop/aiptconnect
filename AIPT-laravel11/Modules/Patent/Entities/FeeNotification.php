<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeNotification extends Model
{
    protected $table = 'pt_fee_notifications';
    
    protected $fillable = [
        'deadline_id',
        'notification_type',
        'sent_to',
        'sent_via',
        'subject',
        'message',
        'sent_at',
        'read_at',
        'status'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'read_at' => 'datetime'
    ];

    public function deadline(): BelongsTo
    {
        return $this->belongsTo(AnnualFeeDeadline::class, 'deadline_id');
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(): void
    {
        $this->update([
            'read_at' => now(),
            'status' => 'read'
        ]);
    }

    /**
     * Get notification type label
     */
    public function getTypeLabelAttribute(): string
    {
        return match($this->notification_type) {
            'initial' => 'Initial Notice',
            'reminder' => 'Reminder',
            'urgent' => 'Urgent Notice',
            'overdue' => 'Overdue Notice',
            default => 'Notification'
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'sent' => 'info',
            'delivered' => 'primary',
            'read' => 'success',
            'failed' => 'danger',
            default => 'secondary'
        };
    }
}
