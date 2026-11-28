<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use Carbon\Carbon;

class ApplicationChange extends Model
{
    protected $table = 'pt_application_changes';

    protected $fillable = [
        'application_id',
        'application_type',
        'change_type',
        'field_name',
        'old_value',
        'new_value',
        'metadata',
        'section',
        'severity',
        'description',
        'is_system_change',
        'ip_address',
        'user_agent',
        'changed_by',
        'changed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'changed_at' => 'datetime',
        'is_system_change' => 'boolean',
    ];

    /**
     * Get the user who made the change
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Get the patent application
     */
    public function patentApplication(): BelongsTo
    {
        return $this->belongsTo(PatentTicket::class, 'application_id');
    }

    /**
     * Scope to filter by application
     */
    public function scopeForApplication($query, $applicationId, $applicationType = 'pt_patent_tkts')
    {
        return $query->where('application_id', $applicationId)
                    ->where('application_type', $applicationType);
    }

    /**
     * Scope to filter by change type
     */
    public function scopeOfType($query, $changeType)
    {
        return $query->where('change_type', $changeType);
    }

    /**
     * Scope to filter by section
     */
    public function scopeInSection($query, $section)
    {
        return $query->where('section', $section);
    }

    /**
     * Scope to filter by severity
     */
    public function scopeBySeverity($query, $severity)
    {
        return $query->where('severity', $severity);
    }

    /**
     * Scope to filter by date range
     */
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('changed_at', [$startDate, $endDate]);
    }

    /**
     * Scope to get recent changes
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('changed_at', '>=', Carbon::now()->subDays((int) $days));
    }

    /**
     * Get formatted change description
     */
    public function getFormattedDescriptionAttribute()
    {
        if ($this->description) {
            return $this->description;
        }

        return $this->generateDescription();
    }

    /**
     * Generate human-readable description
     */
    private function generateDescription()
    {
        $descriptions = [
            'create' => 'Application created',
            'update' => 'Application updated',
            'status_change' => 'Application status changed',
            'client_added' => 'Client added to application',
            'client_removed' => 'Client removed from application',
            'applicant_added' => 'Applicant added to application',
            'applicant_removed' => 'Applicant removed from application',
            'country_added' => 'Country added to application',
            'country_removed' => 'Country removed from application',
            'country_details_updated' => 'Country details updated',
            'assignment_changed' => 'User assignment changed',
            'deadline_updated' => 'Deadline updated',
            'attachment_uploaded' => 'Attachment uploaded',
            'comment_added' => 'Comment added',
        ];

        $baseDescription = $descriptions[$this->change_type] ?? 'Application modified';

        if ($this->field_name) {
            $baseDescription .= " - Field: {$this->field_name}";
        }

        if ($this->old_value && $this->new_value) {
            $baseDescription .= " (from: {$this->old_value} to: {$this->new_value})";
        }

        return $baseDescription;
    }

    /**
     * Get severity badge class
     */
    public function getSeverityBadgeClassAttribute()
    {
        return match($this->severity) {
            'low' => 'badge-success',
            'medium' => 'badge-info',
            'high' => 'badge-warning',
            'critical' => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    /**
     * Get change type badge class
     */
    public function getChangeTypeBadgeClassAttribute()
    {
        return match($this->change_type) {
            'create' => 'badge-success',
            'update' => 'badge-info',
            'delete' => 'badge-danger',
            'status_change' => 'badge-warning',
            default => 'badge-secondary',
        };
    }
}
