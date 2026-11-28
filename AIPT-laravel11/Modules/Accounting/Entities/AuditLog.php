<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class AuditLog extends Model
{
    protected $table = 'acc_audit_logs';

    protected $fillable = [
        'action',
        'module',
        'entity_type',
        'entity_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'url',
        'method',
        'user_id',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'entity_id' => 'integer',
        'user_id' => 'integer',
    ];

    /**
     * Get the user who performed the action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to filter by action
     */
    public function scopeAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to filter by module
     */
    public function scopeModule($query, $module)
    {
        return $query->where('module', $module);
    }

    /**
     * Scope to filter by entity type
     */
    public function scopeEntityType($query, $entityType)
    {
        return $query->where('entity_type', $entityType);
    }

    /**
     * Scope to filter by user
     */
    public function scopeUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to filter by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Get formatted action label
     */
    public function getActionLabelAttribute()
    {
        $labels = [
            'create' => 'Created',
            'update' => 'Updated',
            'delete' => 'Deleted',
            'view' => 'Viewed',
            'export' => 'Exported',
            'import' => 'Imported',
            'print' => 'Printed',
            'send' => 'Sent',
            'approve' => 'Approved',
            'reject' => 'Rejected',
            'cancel' => 'Cancelled',
            'restore' => 'Restored',
            'login' => 'Logged In',
            'logout' => 'Logged Out',
        ];

        return $labels[$this->action] ?? ucfirst($this->action);
    }

    /**
     * Get formatted module label
     */
    public function getModuleLabelAttribute()
    {
        $labels = [
            'invoices' => 'Invoices',
            'clients' => 'Clients',
            'payments' => 'Payments',
            'statements' => 'Statements',
            'services' => 'Services',
            'sections' => 'Sections',
            'attachments' => 'Attachments',
            'reports' => 'Reports',
            'settings' => 'Settings',
            'users' => 'Users',
            'audit' => 'Audit Log',
        ];

        return $labels[$this->module] ?? ucfirst($this->module);
    }

    /**
     * Get the changes summary for updates
     */
    public function getChangesSummaryAttribute()
    {
        if ($this->action !== 'update' || !$this->old_values || !$this->new_values) {
            return null;
        }

        $changes = [];
        foreach ($this->new_values as $key => $newValue) {
            if (isset($this->old_values[$key]) && $this->old_values[$key] !== $newValue) {
                $changes[] = ucfirst(str_replace('_', ' ', $key));
            }
        }

        return implode(', ', $changes);
    }

    /**
     * Get the time ago
     */
    public function getTimeAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }
} 