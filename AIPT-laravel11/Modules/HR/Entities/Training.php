<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    BelongsToMany,
    MorphMany
};
use Carbon\Carbon;
use Modules\HR\Entities\Position;

/**
 * Training Entity
 * 
 * Manages employee training with:
 * - Training programs and courses
 * - Skill development tracking
 * - Certification management
 * - Training effectiveness evaluation
 * - Learning path management
 * - Training budget tracking
 */
class Training extends BaseEntity
{
    protected $table = 'hr_trainings';

    protected $fillable = [
        'name',
        'title',
        'code',
        'description',
        'training_type',
        'type',
        'category',
        'subcategory',
        'department_id',
        'position_id',
        'instructor_id',
        'training_provider',
        'training_format',
        'duration_hours',
        'duration_days',
        'start_date',
        'end_date',
        'registration_deadline',
        'max_participants',
        'min_participants',
        'current_participants',
        'location',
        'is_online',
        'online_platform',
        'materials_required',
        'materials_provided',
        'objectives',
        'prerequisites',
        'learning_objectives',
        'curriculum',
        'assessment_method',
        'passing_score',
        'certification_provided',
        'certification_available',
        'ce_credits',
        'certification_validity_months',
        'cost_per_participant',
        'cost',
        'currency',
        'format',
        'notes',
        'total_budget',
        'is_mandatory',
        'is_recurring',
        'recurrence_pattern',
        'status',
        'completion_criteria',
        'evaluation_criteria',
        'feedback_questions',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'registration_deadline' => 'date',
        'duration_hours' => 'decimal:2',
        'duration_days' => 'integer',
        'max_participants' => 'integer',
        'min_participants' => 'integer',
        'current_participants' => 'integer',
        'is_online' => 'boolean',
        'is_mandatory' => 'boolean',
        'is_recurring' => 'boolean',
        'certification_validity_months' => 'integer',
        'cost_per_participant' => 'decimal:2',
        'total_budget' => 'decimal:2',
        'passing_score' => 'decimal:2',
        'prerequisites' => 'array',
        'learning_objectives' => 'array',
        'curriculum' => 'array',
        'assessment_method' => 'array',
        'evaluation_criteria' => 'array',
        'feedback_questions' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'cost_per_participant',
        'total_budget',
    ];

    protected $cached = [
        'enrollment_rate',
        'completion_rate',
        'effectiveness_score',
        'roi_calculation',
    ];

    protected $cacheTtl = 180; // 3 hours for training data

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Department
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Position
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    /**
     * Instructor
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'instructor_id', 'user_id');
    }

    /**
     * Training participants
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'hr_training_enrollments', 'training_id', 'employee_id', 'id', 'user_id')
            ->withPivot(['enrollment_date', 'completion_date', 'score', 'status', 'feedback', 'is_certified', 'certificate_expiry'])
            ->withTimestamps();
    }

    /**
     * Enrolled participants
     */
    public function enrolledParticipants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'hr_training_enrollments', 'training_id', 'employee_id', 'id', 'user_id')
            ->wherePivot('status', 'enrolled');
    }

    /**
     * Completed participants
     */
    public function completedParticipants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'hr_training_enrollments', 'training_id', 'employee_id', 'id', 'user_id')
            ->wherePivot('status', 'completed');
    }

    /**
     * Training sessions
     */
    public function sessions(): HasMany
    {
        // Temporarily disabled - TrainingSession entity not yet created
        return $this->hasMany(\Modules\HR\Entities\Training::class, 'id')->whereRaw('1 = 0');
    }

    /**
     * Training materials
     */
    public function materials(): HasMany
    {
        // Temporarily disabled - TrainingMaterial entity not yet created
        return $this->hasMany(\Modules\HR\Entities\Training::class, 'id')->whereRaw('1 = 0');
    }

    /**
     * Training assessments
     */
    public function assessments(): HasMany
    {
        // Temporarily disabled - TrainingAssessment entity not yet created
        return $this->hasMany(\Modules\HR\Entities\Training::class, 'id')->whereRaw('1 = 0');
    }

    /**
     * Training feedback
     */
    public function feedback(): HasMany
    {
        // Temporarily disabled - TrainingFeedback entity not yet created
        return $this->hasMany(\Modules\HR\Entities\Training::class, 'id')->whereRaw('1 = 0');
    }

    /**
     * Training documents
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Training history
     */
    public function history(): HasMany
    {
        // Temporarily disabled - TrainingHistory entity not yet created
        return $this->hasMany(\Modules\HR\Entities\Training::class, 'id')->whereRaw('1 = 0');
    }

    /**
     * Training enrollments (alias for enrolledParticipants)
     */
    public function enrollments(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'hr_training_enrollments', 'training_id', 'employee_id', 'id', 'user_id')
            ->withPivot(['enrollment_date', 'completion_date', 'score', 'status', 'feedback', 'is_certified', 'certificate_expiry'])
            ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get enrollment rate
     */
    public function getEnrollmentRateAttribute(): float
    {
        if ($this->max_participants === 0) {
            return 0;
        }

        return round(($this->current_participants / $this->max_participants) * 100, 2);
    }

    /**
     * Get completion rate
     */
    public function getCompletionRateAttribute(): float
    {
        if ($this->current_participants === 0) {
            return 0;
        }

        $completedCount = $this->completedParticipants()->count();
        return round(($completedCount / $this->current_participants) * 100, 2);
    }

    /**
     * Get effectiveness score
     */
    public function getEffectivenessScoreAttribute(): float
    {
        $feedback = $this->feedback()->whereNotNull('rating')->get();
        
        if ($feedback->isEmpty()) {
            return 0;
        }

        return round($feedback->avg('rating'), 2);
    }

    /**
     * Get ROI calculation
     */
    public function getRoiCalculationAttribute(): array
    {
        $totalCost = $this->total_budget;
        $participantCount = $this->completedParticipants()->count();
        
        if ($totalCost === 0 || $participantCount === 0) {
            return [
                'roi_percentage' => 0,
                'cost_per_participant' => 0,
                'total_investment' => $totalCost,
                'participant_count' => $participantCount,
            ];
        }

        $costPerParticipant = $totalCost / $participantCount;
        
        // In a real implementation, this would calculate actual ROI based on performance improvements
        // For now, return a placeholder calculation
        $estimatedBenefit = $costPerParticipant * 2; // Assume 2x return
        $roiPercentage = (($estimatedBenefit - $costPerParticipant) / $costPerParticipant) * 100;

        return [
            'roi_percentage' => round($roiPercentage, 2),
            'cost_per_participant' => round($costPerParticipant, 2),
            'total_investment' => $totalCost,
            'participant_count' => $participantCount,
            'estimated_benefit' => round($estimatedBenefit, 2),
        ];
    }

    /**
     * Get training status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'draft' => 'bg-secondary',
            'scheduled' => 'bg-info',
            'enrolling' => 'bg-primary',
            'in_progress' => 'bg-warning',
            'completed' => 'bg-success',
            'cancelled' => 'bg-danger',
            'postponed' => 'bg-dark',
        ];

        $badgeClass = $statuses[$this->status] ?? 'bg-secondary';
        
        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst(str_replace('_', ' ', (string) $this->status))) . '</span>';
    }

    /**
     * Get training type name
     */
    public function getTrainingTypeNameAttribute(): string
    {
        $types = [
            'technical' => 'Technical Training',
            'soft_skills' => 'Soft Skills Training',
            'leadership' => 'Leadership Development',
            'compliance' => 'Compliance Training',
            'safety' => 'Safety Training',
            'product' => 'Product Training',
            'process' => 'Process Training',
            'certification' => 'Certification Program',
            'workshop' => 'Workshop',
            'seminar' => 'Seminar',
            'conference' => 'Conference',
            'e_learning' => 'E-Learning',
            'on_the_job' => 'On-the-Job Training',
            'mentoring' => 'Mentoring Program',
            'coaching' => 'Coaching Program',
        ];

        return $types[$this->training_type] ?? ucfirst($this->training_type);
    }

    /**
     * Get training format name
     */
    public function getTrainingFormatNameAttribute(): string
    {
        $formats = [
            'classroom' => 'Classroom',
            'virtual' => 'Virtual Classroom',
            'hybrid' => 'Hybrid',
            'self_paced' => 'Self-Paced',
            'blended' => 'Blended Learning',
            'workshop' => 'Workshop',
            'simulation' => 'Simulation',
            'case_study' => 'Case Study',
            'role_play' => 'Role Play',
            'group_discussion' => 'Group Discussion',
        ];

        return $formats[$this->training_format] ?? ucfirst($this->training_format);
    }

    /**
     * Check if training is full
     */
    public function getIsFullAttribute(): bool
    {
        return $this->current_participants >= $this->max_participants;
    }

    /**
     * Check if training is enrolling
     */
    public function getIsEnrollingAttribute(): bool
    {
        return $this->status === 'enrolling' && !$this->is_full;
    }

    /**
     * Check if training is in progress
     */
    public function getIsInProgressAttribute(): bool
    {
        return $this->status === 'in_progress';
    }

    /**
     * Check if training is completed
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if training is mandatory
     */
    public function getIsMandatoryAttribute(): bool
    {
        return $this->is_mandatory;
    }

    /**
     * Check if training is online
     */
    public function getIsOnlineAttribute(): bool
    {
        return $this->is_online;
    }

    /**
     * Check if training can be enrolled
     */
    public function getCanBeEnrolledAttribute(): bool
    {
        return $this->is_enrolling && !$this->is_full;
    }

    /**
     * Check if training can be started
     */
    public function getCanBeStartedAttribute(): bool
    {
        return $this->status === 'scheduled' && $this->start_date->isToday();
    }

    /**
     * Check if training can be completed
     */
    public function getCanBeCompletedAttribute(): bool
    {
        return $this->is_in_progress && $this->end_date->isPast();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for active trainings
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['scheduled', 'enrolling', 'in_progress']);
    }

    /**
     * Scope for completed trainings
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for mandatory trainings
     */
    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    /**
     * Scope for online trainings
     */
    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }

    /**
     * Scope for trainings by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('training_type', $type);
    }

    /**
     * Scope for trainings by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope for trainings by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope for trainings by position
     */
    public function scopeByPosition($query, $positionId)
    {
        return $query->where('position_id', $positionId);
    }

    /**
     * Scope for trainings by instructor
     */
    public function scopeByInstructor($query, $instructorId)
    {
        return $query->where('instructor_id', $instructorId);
    }

    /**
     * Scope for trainings by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_date', [$startDate, $endDate]);
    }

    /**
     * Scope for upcoming trainings
     */
    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>=', now())
                    ->whereIn('status', ['scheduled', 'enrolling']);
    }

    /**
     * Scope for overdue trainings
     */
    public function scopeOverdue($query)
    {
        return $query->where('end_date', '<', now())
                    ->whereIn('status', ['scheduled', 'enrolling', 'in_progress']);
    }

    /**
     * Scope for trainings with available seats
     */
    public function scopeWithAvailableSeats($query)
    {
        return $query->whereRaw('current_participants < max_participants')
                    ->whereIn('status', ['scheduled', 'enrolling']);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if training can be enrolled
     */
    public function canBeEnrolled(): bool
    {
        return $this->can_be_enrolled;
    }

    /**
     * Check if training can be started
     */
    public function canBeStarted(): bool
    {
        return $this->can_be_started;
    }

    /**
     * Check if training can be completed
     */
    public function canBeCompleted(): bool
    {
        return $this->can_be_completed;
    }

    /**
     * Enroll participant
     */
    public function enrollParticipant($employeeId): bool
    {
        if (!$this->canBeEnrolled()) {
            return false;
        }

        // Check if employee is already enrolled
        if ($this->participants()->where('employee_id', $employeeId)->exists()) {
            return false;
        }

        // Enroll participant
        $this->participants()->attach($employeeId, [
            'enrollment_date' => now(),
            'status' => 'enrolled',
        ]);

        // Update participant count
        $this->increment('current_participants');

        // Log enrollment
        $this->logEnrollment($employeeId);

        return true;
    }

    /**
     * Start training
     */
    public function startTraining(): bool
    {
        if (!$this->canBeStarted()) {
            return false;
        }

        $this->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        // Log start
        $this->logStart();

        return true;
    }

    /**
     * Complete training
     */
    public function completeTraining(): bool
    {
        if (!$this->canBeCompleted()) {
            return false;
        }

        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Issue certificates to completed participants
        $this->issueCertificates();

        // Log completion
        $this->logCompletion();

        return true;
    }

    /**
     * Issue certificates
     */
    protected function issueCertificates(): void
    {
        $completedParticipants = $this->completedParticipants();
        
        foreach ($completedParticipants as $participant) {
            $pivot = $participant->pivot;
            
            if ($pivot->score >= $this->passing_score) {
                $pivot->update([
                    'certificate_issued' => true,
                    'certificate_expiry' => $this->certification_validity_months ? 
                        now()->addMonths((int) $this->certification_validity_months) : null,
                ]);
            }
        }
    }

    /**
     * Log enrollment
     */
    protected function logEnrollment($employeeId): void
    {
        $this->history()->create([
            'action' => 'enrolled',
            'performed_by' => $employeeId,
            'notes' => 'Employee enrolled in training',
            'timestamp' => now(),
        ]);
    }

    /**
     * Log start
     */
    protected function logStart(): void
    {
        $this->history()->create([
            'action' => 'started',
            'performed_by' => $this->instructor_id,
            'notes' => 'Training started',
            'timestamp' => now(),
        ]);
    }

    /**
     * Log completion
     */
    protected function logCompletion(): void
    {
        $this->history()->create([
            'action' => 'completed',
            'performed_by' => $this->instructor_id,
            'notes' => 'Training completed',
            'timestamp' => now(),
        ]);
    }

    /**
     * Get training summary
     */
    public function getTrainingSummary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'training_type' => $this->training_type_name,
            'category' => $this->category,
            'format' => $this->training_format_name,
            'duration' => $this->duration_hours . ' hours',
            'start_date' => $this->start_date->format('M d, Y'),
            'end_date' => $this->end_date->format('M d, Y'),
            'location' => $this->location,
            'is_online' => $this->is_online,
            'is_mandatory' => $this->is_mandatory,
            'status' => $this->status,
            'status_badge' => $this->status_badge,
            'enrollment_rate' => $this->enrollment_rate,
            'completion_rate' => $this->completion_rate,
            'effectiveness_score' => $this->effectiveness_score,
            'instructor' => $this->instructor ? $this->instructor->full_name : 'Not Assigned',
            'department' => $this->department ? $this->department->name : 'Not Assigned',
            'position' => $this->position ? $this->position->title : 'Not Assigned',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    /**
     * Get validation rules
     */
    public static function getValidationRules(string $action = 'create'): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:hr_trainings,code',
            'description' => 'nullable|string|max:2000',
            'training_type' => 'required|in:technical,soft_skills,leadership,compliance,safety,product,process,certification,workshop,seminar,conference,e_learning,on_the_job,mentoring,coaching',
            'category' => 'required|string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:hr_departments,id',
            'position_id' => 'nullable|exists:hr_positions,id',
            'instructor_id' => 'nullable|exists:hr_employees,user_id',
            'training_provider' => 'nullable|string|max:255',
            'training_format' => 'required|in:classroom,virtual,hybrid,self_paced,blended,workshop,simulation,case_study,role_play,group_discussion',
            'duration_hours' => 'required|numeric|min:0.5|max:1000',
            'duration_days' => 'nullable|integer|min:1|max:365',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'registration_deadline' => 'nullable|date|before:start_date',
            'max_participants' => 'required|integer|min:1|max:10000',
            'min_participants' => 'nullable|integer|min:1|max:max_participants',
            'location' => 'nullable|string|max:255',
            'is_online' => 'boolean',
            'online_platform' => 'nullable|string|max:100',
            'materials_required' => 'nullable|string|max:500',
            'prerequisites' => 'nullable|array',
            'learning_objectives' => 'nullable|array',
            'curriculum' => 'nullable|array',
            'assessment_method' => 'nullable|array',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'certification_provided' => 'boolean',
            'certification_validity_months' => 'nullable|integer|min:1|max:120',
            'cost_per_participant' => 'nullable|numeric|min:0|max:999999',
            'total_budget' => 'nullable|numeric|min:0|max:99999999',
            'is_mandatory' => 'boolean',
            'is_recurring' => 'boolean',
            'recurrence_pattern' => 'nullable|string|max:100',
            'status' => 'required|in:draft,scheduled,enrolling,in_progress,completed,cancelled,postponed',
            'completion_criteria' => 'nullable|string|max:500',
            'evaluation_criteria' => 'nullable|array',
            'feedback_questions' => 'nullable|array',
        ];

        if ($action === 'update') {
            $rules['code'] = Rule::unique('hr_trainings', 'code')->ignore(request()->route('training'));
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'name.required' => 'Training name is required.',
            'code.required' => 'Training code is required.',
            'code.unique' => 'Training code already exists.',
            'training_type.required' => 'Training type is required.',
            'training_type.in' => 'Training type must be one of the allowed values.',
            'category.required' => 'Category is required.',
            'department_id.exists' => 'Selected department is invalid.',
            'position_id.exists' => 'Selected position is invalid.',
            'instructor_id.exists' => 'Selected instructor is invalid.',
            'training_format.required' => 'Training format is required.',
            'training_format.in' => 'Training format must be one of the allowed values.',
            'duration_hours.required' => 'Duration in hours is required.',
            'duration_hours.numeric' => 'Duration must be a number.',
            'duration_hours.min' => 'Duration must be at least 0.5 hours.',
            'duration_hours.max' => 'Duration cannot exceed 1000 hours.',
            'start_date.required' => 'Start date is required.',
            'start_date.date' => 'Start date must be a valid date.',
            'start_date.after_or_equal' => 'Start date cannot be in the past.',
            'end_date.required' => 'End date is required.',
            'end_date.date' => 'End date must be a valid date.',
            'end_date.after' => 'End date must be after start date.',
            'registration_deadline.date' => 'Registration deadline must be a valid date.',
            'registration_deadline.before' => 'Registration deadline must be before start date.',
            'max_participants.required' => 'Maximum participants is required.',
            'max_participants.integer' => 'Maximum participants must be a whole number.',
            'max_participants.min' => 'Maximum participants must be at least 1.',
            'max_participants.max' => 'Maximum participants cannot exceed 10000.',
            'min_participants.integer' => 'Minimum participants must be a whole number.',
            'min_participants.min' => 'Minimum participants must be at least 1.',
            'min_participants.max' => 'Minimum participants cannot exceed maximum participants.',
            'passing_score.numeric' => 'Passing score must be a number.',
            'passing_score.min' => 'Passing score cannot be negative.',
            'passing_score.max' => 'Passing score cannot exceed 100.',
            'certification_validity_months.integer' => 'Certification validity must be a whole number.',
            'certification_validity_months.min' => 'Certification validity must be at least 1 month.',
            'certification_validity_months.max' => 'Certification validity cannot exceed 120 months.',
            'cost_per_participant.numeric' => 'Cost per participant must be a number.',
            'cost_per_participant.min' => 'Cost per participant cannot be negative.',
            'total_budget.numeric' => 'Total budget must be a number.',
            'total_budget.min' => 'Total budget cannot be negative.',
            'status.required' => 'Status is required.',
            'status.in' => 'Status must be one of the allowed values.',
        ];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'name' => 'training name',
            'code' => 'training code',
            'description' => 'description',
            'training_type' => 'training type',
            'category' => 'category',
            'subcategory' => 'subcategory',
            'department_id' => 'department',
            'position_id' => 'position',
            'instructor_id' => 'instructor',
            'training_provider' => 'training provider',
            'training_format' => 'training format',
            'duration_hours' => 'duration in hours',
            'duration_days' => 'duration in days',
            'start_date' => 'start date',
            'end_date' => 'end date',
            'registration_deadline' => 'registration deadline',
            'max_participants' => 'maximum participants',
            'min_participants' => 'minimum participants',
            'location' => 'location',
            'is_online' => 'online training',
            'online_platform' => 'online platform',
            'materials_required' => 'materials required',
            'prerequisites' => 'prerequisites',
            'learning_objectives' => 'learning objectives',
            'curriculum' => 'curriculum',
            'assessment_method' => 'assessment method',
            'passing_score' => 'passing score',
            'certification_provided' => 'certification provided',
            'certification_validity_months' => 'certification validity',
            'cost_per_participant' => 'cost per participant',
            'total_budget' => 'total budget',
            'is_mandatory' => 'mandatory training',
            'is_recurring' => 'recurring training',
            'recurrence_pattern' => 'recurrence pattern',
            'status' => 'status',
            'completion_criteria' => 'completion criteria',
            'evaluation_criteria' => 'evaluation criteria',
            'feedback_questions' => 'feedback questions',
        ];
    }
}
