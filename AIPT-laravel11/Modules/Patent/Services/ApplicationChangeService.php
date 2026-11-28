<?php

namespace Modules\Patent\Services;

use Modules\Patent\Entities\ApplicationChange;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ApplicationChangeService
{
    public function __construct(
        protected PatentNotificationService $notificationService
    ) {
    }

    /**
     * Track a change in patent application
     */
    public function trackChange(
        int $applicationId,
        string $changeType,
        ?string $fieldName = null,
        $oldValue = null,
        $newValue = null,
        string $section = 'main_application',
        string $severity = 'medium',
        ?string $description = null,
        array $metadata = [],
        string $applicationType = 'pt_patent_tkts'
    ): ApplicationChange {
        $change = ApplicationChange::create([
            'application_id' => $applicationId,
            'application_type' => $applicationType,
            'change_type' => $changeType,
            'field_name' => $fieldName,
            'old_value' => $this->formatValue($oldValue),
            'new_value' => $this->formatValue($newValue),
            'metadata' => $metadata,
            'section' => $section,
            'severity' => $severity,
            'description' => $description,
            'is_system_change' => !Auth::check(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'changed_by' => Auth::id(),
            'changed_at' => now(),
        ]);

        $this->notificationService->notifyFromChange($change);

        return $change;
    }

    /**
     * Track application creation
     */
    public function trackApplicationCreation(int $applicationId, array $applicationData): ApplicationChange
    {
        return $this->trackChange(
            applicationId: $applicationId,
            changeType: 'create',
            section: 'main_application',
            severity: 'high',
            description: 'Patent application created',
            metadata: [
                'application_title' => $applicationData['application_title'] ?? null,
                'aipt_ref' => $applicationData['aipt_ref'] ?? null,
                'client_ref' => $applicationData['client_ref'] ?? null,
            ]
        );
    }

    /**
     * Track field changes
     */
    public function trackFieldChanges(int $applicationId, array $oldData, array $newData, string $section = 'main_application'): array
    {
        $changes = [];
        $trackableFields = $this->getTrackableFields();

        foreach ($newData as $field => $newValue) {
            if (isset($trackableFields[$field]) && isset($oldData[$field])) {
                $oldValue = $oldData[$field];
                
                if ($this->hasChanged($oldValue, $newValue)) {
                    $changes[] = $this->trackChange(
                        applicationId: $applicationId,
                        changeType: 'update',
                        fieldName: $field,
                        oldValue: $oldValue,
                        newValue: $newValue,
                        section: $section,
                        severity: $trackableFields[$field]['severity'] ?? 'medium',
                        description: $trackableFields[$field]['description'] ?? null,
                        metadata: [
                            'field_label' => $trackableFields[$field]['label'] ?? $field,
                            'field_type' => $trackableFields[$field]['type'] ?? 'text',
                        ]
                    );
                }
            }
        }

        return $changes;
    }

    /**
     * Track status changes
     */
    public function trackStatusChange(int $applicationId, string $oldStatus, string $newStatus): ApplicationChange
    {
        return $this->trackChange(
            applicationId: $applicationId,
            changeType: 'status_change',
            fieldName: 'application_status',
            oldValue: $oldStatus,
            newValue: $newStatus,
            section: 'main_application',
            severity: 'high',
            description: "Application status changed from '{$oldStatus}' to '{$newStatus}'",
            metadata: [
                'status_transition' => "{$oldStatus} → {$newStatus}",
                'requires_notification' => $this->requiresNotification($oldStatus, $newStatus),
            ]
        );
    }

    /**
     * Track relationship changes (clients, applicants, countries, etc.)
     */
    public function trackRelationshipChange(
        int $applicationId,
        string $relationType,
        string $action,
        array $relationshipData,
        string $section = 'relationships'
    ): ApplicationChange {
        $changeTypes = [
            'client' => ['added' => 'client_added', 'removed' => 'client_removed'],
            'applicant' => ['added' => 'applicant_added', 'removed' => 'applicant_removed'],
            'country' => ['added' => 'country_added', 'removed' => 'country_removed'],
            'assigned_user' => ['added' => 'assignment_added', 'removed' => 'assignment_removed'],
        ];

        $changeType = $changeTypes[$relationType][$action] ?? 'relationship_changed';
        
        return $this->trackChange(
            applicationId: $applicationId,
            changeType: $changeType,
            section: $section,
            severity: 'medium',
            description: ucfirst($relationType) . ' ' . $action,
            metadata: array_merge($relationshipData, [
                'relationship_type' => $relationType,
                'action' => $action,
            ])
        );
    }

    /**
     * Track country details changes
     */
    public function trackCountryDetailsChange(
        int $applicationId,
        int $countryId,
        array $oldData,
        array $newData
    ): array {
        $changes = [];
        $countryFields = [
            'filing_no' => ['label' => 'Filing Number', 'severity' => 'high'],
            'filing_date' => ['label' => 'Filing Date', 'severity' => 'high'],
            'priority_no' => ['label' => 'Priority Number', 'severity' => 'medium'],
            'priority_date' => ['label' => 'Priority Date', 'severity' => 'medium'],
            'route' => ['label' => 'Route', 'severity' => 'medium'],
            'associate_id' => ['label' => 'Associate', 'severity' => 'low'],
            'methode_id' => ['label' => 'Method', 'severity' => 'low'],
            'assigned_to' => ['label' => 'Assigned To', 'severity' => 'medium'],
        ];

        foreach ($newData as $field => $newValue) {
            if (isset($countryFields[$field]) && isset($oldData[$field])) {
                $oldValue = $oldData[$field];
                
                if ($this->hasChanged($oldValue, $newValue)) {
                    $changes[] = $this->trackChange(
                        applicationId: $applicationId,
                        changeType: 'country_details_updated',
                        fieldName: $field,
                        oldValue: $oldValue,
                        newValue: $newValue,
                        section: 'country_details',
                        severity: $countryFields[$field]['severity'],
                        description: "Country details updated: {$countryFields[$field]['label']}",
                        metadata: [
                            'country_id' => $countryId,
                            'field_label' => $countryFields[$field]['label'],
                        ]
                    );
                }
            }
        }

        return $changes;
    }

    /**
     * Track file uploads
     */
    public function trackFileUpload(int $applicationId, string $fileName, string $filePath, string $fileType = 'attachment'): ApplicationChange
    {
        return $this->trackChange(
            applicationId: $applicationId,
            changeType: 'attachment_uploaded',
            section: 'attachments',
            severity: 'low',
            description: "File uploaded: {$fileName}",
            metadata: [
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'file_size' => file_exists(public_path($filePath)) ? filesize(public_path($filePath)) : null,
            ]
        );
    }

    /**
     * Track comments
     */
    public function trackComment(int $applicationId, string $comment, ?string $filePath = null): ApplicationChange
    {
        return $this->trackChange(
            applicationId: $applicationId,
            changeType: 'comment_added',
            section: 'comments',
            severity: 'low',
            description: 'Comment added to application',
            metadata: [
                'comment' => $comment,
                'file_path' => $filePath,
                'comment_length' => strlen($comment),
            ]
        );
    }

    /**
     * Get changes for an application
     */
    public function getApplicationChanges(
        int $applicationId,
        ?string $section = null,
        ?string $changeType = null,
        ?string $severity = null,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        int $limit = 50
    ) {
        $query = ApplicationChange::forApplication($applicationId)
            ->with('user')
            ->orderBy('changed_at', 'desc');

        if ($section) {
            $query->inSection($section);
        }

        if ($changeType) {
            $query->ofType($changeType);
        }

        if ($severity) {
            $query->bySeverity($severity);
        }

        if ($startDate && $endDate) {
            $query->inDateRange($startDate, $endDate);
        }

        return $query->limit($limit)->get();
    }

    /**
     * Get change statistics
     */
    public function getChangeStatistics(int $applicationId, int $days = 30): array
    {
        $changes = ApplicationChange::forApplication($applicationId)
            ->recent($days)
            ->get();

        return [
            'total_changes' => $changes->count(),
            'by_type' => $changes->groupBy('change_type')->map->count(),
            'by_section' => $changes->groupBy('section')->map->count(),
            'by_severity' => $changes->groupBy('severity')->map->count(),
            'by_user' => $changes->groupBy('changed_by')->map->count(),
            'recent_activity' => $changes->take(10),
        ];
    }

    /**
     * Get system-wide change analytics
     */
    public function getSystemAnalytics(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $query = ApplicationChange::query();

        if ($startDate && $endDate) {
            $query->inDateRange($startDate, $endDate);
        } else {
            $query->recent(30);
        }

        $changes = $query->get();

        return [
            'total_changes' => $changes->count(),
            'applications_affected' => $changes->pluck('application_id')->unique()->count(),
            'most_active_applications' => $changes->groupBy('application_id')->map->count()->sortDesc()->take(10),
            'change_types_distribution' => $changes->groupBy('change_type')->map->count(),
            'sections_distribution' => $changes->groupBy('section')->map->count(),
            'severity_distribution' => $changes->groupBy('severity')->map->count(),
            'daily_activity' => $changes->groupBy(function ($change) {
                return $change->changed_at->format('Y-m-d');
            })->map->count(),
            'hourly_activity' => $changes->groupBy(function ($change) {
                return $change->changed_at->format('H');
            })->map->count(),
        ];
    }

    /**
     * Get the patent application shown on the changes pages
     */
    public function findApplication(int $applicationId): ?object
    {
        return DB::table('pt_patent_tkts')
            ->where('id', $applicationId)
            ->first();
    }

    /**
     * Get the sections and change types used by an application (filter options)
     */
    public function getFilterOptions(int $applicationId): array
    {
        return [
            'sections' => ApplicationChange::forApplication($applicationId)
                ->distinct()
                ->pluck('section')
                ->filter()
                ->sort(),
            'changeTypes' => ApplicationChange::forApplication($applicationId)
                ->distinct()
                ->pluck('change_type')
                ->filter()
                ->sort(),
        ];
    }

    /**
     * Get title / AIPT ref for the most active applications ([application_id => change count])
     */
    public function getTopApplications(iterable $mostActiveApplications): Collection
    {
        return collect($mostActiveApplications)
            ->map(function ($changeCount, $applicationId) {
                $application = $this->findApplication($applicationId);

                return [
                    'id' => $applicationId,
                    'title' => $application->application_title ?? 'N/A',
                    'aipt_ref' => $application->aipt_ref ?? 'N/A',
                    'change_count' => $changeCount,
                ];
            })
            ->values();
    }

    /**
     * Get a single change with its user
     */
    public function findChange(int $changeId): ApplicationChange
    {
        return ApplicationChange::with('user')->findOrFail($changeId);
    }

    /**
     * ApplicationChangeController::changeDetails: the change as its JSON "data" block. A missing change (or any
     * other error) is returned, not thrown.
     *
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryChangeDetails($changeId): array
    {
        try {
            $change = ApplicationChange::with('user')->findOrFail($changeId);

            return [
                'success' => true,
                'data' => [
                    'id' => $change->id,
                    'change_type' => $change->change_type,
                    'section' => $change->section,
                    'field_name' => $change->field_name,
                    'old_value' => $change->old_value,
                    'new_value' => $change->new_value,
                    'severity' => $change->severity,
                    'description' => $change->formatted_description,
                    'metadata' => $change->metadata,
                    'changed_by' => $change->user->username ?? 'System',
                    'changed_at' => $change->changed_at->format('Y-m-d H:i:s'),
                    'ip_address' => $change->ip_address,
                    'user_agent' => $change->user_agent,
                ],
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get the latest changes, optionally for one application
     */
    public function getRecentChanges(int $limit, $applicationId = null): Collection
    {
        $query = ApplicationChange::with('user')
            ->orderBy('changed_at', 'desc');

        if ($applicationId) {
            $query->forApplication($applicationId);
        }

        return $query->limit($limit)->get();
    }

    /**
     * Compare field values between two dates: first old value, last new value and every change in between
     */
    public function compareVersions(int $applicationId, Carbon $fromDate, Carbon $toDate): array
    {
        $changes = ApplicationChange::forApplication($applicationId)
            ->inDateRange($fromDate, $toDate)
            ->orderBy('changed_at', 'asc')
            ->get();

        // Group changes by field
        $fieldChanges = $changes->groupBy('field_name');

        $comparison = [];
        foreach ($fieldChanges as $fieldName => $fieldChangeList) {
            $firstChange = $fieldChangeList->first();
            $lastChange = $fieldChangeList->last();

            $comparison[$fieldName] = [
                'field_name' => $fieldName,
                'initial_value' => $firstChange->old_value,
                'final_value' => $lastChange->new_value,
                'change_count' => $fieldChangeList->count(),
                'changes' => $fieldChangeList->map(function ($change) {
                    return [
                        'old_value' => $change->old_value,
                        'new_value' => $change->new_value,
                        'changed_at' => $change->changed_at,
                        'changed_by' => $change->user->username ?? 'System',
                    ];
                }),
            ];
        }

        return $comparison;
    }

    /**
     * Get trackable fields configuration
     */
    private function getTrackableFields(): array
    {
        return [
            'application_status' => [
                'label' => 'Application Status',
                'type' => 'enum',
                'severity' => 'high',
                'description' => 'Application status changed'
            ],
            'client_ref' => [
                'label' => 'Client Reference',
                'type' => 'string',
                'severity' => 'medium'
            ],
            'aipt_ref' => [
                'label' => 'AIPT Reference',
                'type' => 'string',
                'severity' => 'high'
            ],
            'application_title' => [
                'label' => 'Application Title',
                'type' => 'string',
                'severity' => 'medium'
            ],
            'pct_no' => [
                'label' => 'PCT Number',
                'type' => 'string',
                'severity' => 'medium'
            ],
            'pct_date' => [
                'label' => 'PCT Date',
                'type' => 'date',
                'severity' => 'medium'
            ],
            'associate_id' => [
                'label' => 'Associate',
                'type' => 'foreign_key',
                'severity' => 'low'
            ],
            'procedure_id' => [
                'label' => 'Procedure',
                'type' => 'foreign_key',
                'severity' => 'low'
            ],
            'methode_id' => [
                'label' => 'Method',
                'type' => 'foreign_key',
                'severity' => 'low'
            ],
            'attachment' => [
                'label' => 'Attachments',
                'type' => 'json',
                'severity' => 'low'
            ],
        ];
    }

    /**
     * Check if a value has changed
     */
    private function hasChanged($oldValue, $newValue): bool
    {
        // Handle null values
        if ($oldValue === null && $newValue === null) {
            return false;
        }
        
        if ($oldValue === null || $newValue === null) {
            return true;
        }

        // Handle arrays/objects
        if (is_array($oldValue) || is_array($newValue)) {
            return json_encode($oldValue) !== json_encode($newValue);
        }

        // Handle dates
        if ($oldValue instanceof Carbon || $newValue instanceof Carbon) {
            return $oldValue?->format('Y-m-d H:i:s') !== $newValue?->format('Y-m-d H:i:s');
        }

        return (string) $oldValue !== (string) $newValue;
    }

    /**
     * Format value for storage
     */
    private function formatValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value);
        }

        if ($value instanceof Carbon) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string) $value;
    }

    /**
     * Check if status change requires notification
     */
    private function requiresNotification(string $oldStatus, string $newStatus): bool
    {
        $criticalTransitions = [
            'Active' => ['Rejected', 'Abandon', 'Closed'],
            'Under filing' => ['Active', 'Rejected'],
            'Inquiry' => ['Active', 'Rejected'],
        ];

        return isset($criticalTransitions[$oldStatus]) && 
               in_array($newStatus, $criticalTransitions[$oldStatus]);
    }
}
