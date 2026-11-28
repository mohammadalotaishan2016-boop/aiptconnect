<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use Modules\Litigation\Database\factories\LiCaseAuditLogFactory;

class LiCaseAuditLog extends Model
{
    use HasFactory;

    protected $table = 'li_case_audit_logs';
    
    protected $fillable = [
        'case_id',
        'user_id',
        'action',
        'field_name',
        'old_value',
        'new_value',
        'description',
        'changes',
        'ip_address',
        'user_agent'
    ];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Create a new factory instance for the model.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    protected static function newFactory()
    {
        return LiCaseAuditLogFactory::new();
    }

    // Relationships
    public function case()
    {
        return $this->belongsTo(LiCases::class, 'case_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    // Scopes
    public function scopeForCase($query, $caseId)
    {
        return $query->where('case_id', $caseId);
    }

    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', Carbon::now()->subDays((int) $days));
    }

    // Helper methods
    public function getFormattedDateAttribute()
    {
        return $this->created_at->format('M d, Y \a\t g:i A');
    }

    public function getActionBadgeClassAttribute()
    {
        $badgeClasses = [
            'created' => 'badge-success',
            'updated' => 'badge-primary',
            'deleted' => 'badge-danger',
            'status_changed' => 'badge-warning',
            'assigned' => 'badge-info',
            'procedure_changed' => 'badge-secondary',
            'procedure_completed' => 'badge-success',
            'file_uploaded' => 'badge-dark',
            'note_added' => 'badge-light'
        ];

        return $badgeClasses[$this->action] ?? 'badge-secondary';
    }

    public function getFormattedChangesAttribute()
    {
        if (!$this->changes) {
            return null;
        }

        $formatted = [];
        foreach ($this->changes as $field => $change) {
            $formatted[] = ucfirst(str_replace('_', ' ', $field)) . ': "' . ($change['old'] ?? 'N/A') . '" → "' . ($change['new'] ?? 'N/A') . '"';
        }

        return implode(', ', $formatted);
    }
}