<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    MorphMany
};
use Carbon\Carbon;
use App\Models\User;
use App\Traits\Auditable;

/**
 * Performance Entity
 * 
 * Manages employee performance with:
 * - Performance reviews and evaluations
 * - Goal setting and tracking
 * - Competency assessments
 * - 360-degree feedback
 * - Performance improvement plans
 * - Career development tracking
 */
class Performance extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_performances';

    protected $fillable = [
        'employee_id',
        'reviewer_id',
        'review_type',
        'review_period',
        'review_date',
        'next_review_date',
        'overall_rating',
        'performance_level',
        'goals_achieved',
        'goals_missed',
        'strengths',
        'weaknesses',
        'improvement_areas',
        'development_plan',
        'career_aspirations',
        'training_recommendations',
        'promotion_readiness',
        'salary_recommendation',
        'bonus_recommendation',
        'status',
        'review_notes',
        'employee_comments',
        'manager_comments',
        'hr_comments',
        'is_self_assessment',
        'is_peer_review',
        'is_360_degree',
        'competency_scores',
        'behavioral_ratings',
        'technical_ratings',
        'leadership_ratings',
        'teamwork_ratings',
        'communication_ratings',
        'problem_solving_ratings',
        'initiative_ratings',
        'reliability_ratings',
        'adaptability_ratings',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
        // Competency rating fields
        'job_knowledge',
        'quality_of_work',
        'quantity_of_work',
        'communication_skills',
        'teamwork',
        'initiative',
        'problem_solving',
        'attendance_punctuality',
        // Additional fields
        'goals',
        'areas_for_improvement',
        'comments',
    ];

    protected $casts = [
        'review_date' => 'date',
        'next_review_date' => 'date',
        'overall_rating' => 'integer',
        'job_knowledge' => 'integer',
        'quality_of_work' => 'integer',
        'quantity_of_work' => 'integer',
        'communication_skills' => 'integer',
        'teamwork' => 'integer',
        'initiative' => 'integer',
        'problem_solving' => 'integer',
        'attendance_punctuality' => 'integer',
        'goals_achieved' => 'integer',
        'goals_missed' => 'integer',
        'overall_score' => 'float',
        'strengths' => 'array',
        'weaknesses' => 'array',
        'improvement_areas' => 'array',
        'development_plan' => 'array',
        'career_aspirations' => 'array',
        'training_recommendations' => 'array',
        'competency_scores' => 'array',
        'behavioral_ratings' => 'array',
        'technical_ratings' => 'array',
        'leadership_ratings' => 'array',
        'teamwork_ratings' => 'array',
        'communication_ratings' => 'array',
        'problem_solving_ratings' => 'array',
        'initiative_ratings' => 'array',
        'reliability_ratings' => 'array',
        'adaptability_ratings' => 'array',
        'is_self_assessment' => 'boolean',
        'is_peer_review' => 'boolean',
        'is_360_degree' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = [
        'performance_score',
        'performance_level_text',
        'status_text',
        'review_type_text',
        'days_until_next_review',
        'is_overdue',
        'can_edit',
        'can_approve',
        'can_submit',
    ];

    /**
     * Get the employee that owns the performance review
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Get the reviewer who conducted the performance review
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewer_id');
    }

    /**
     * Get the user who created the performance review
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the performance review
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the user who deleted the performance review
     */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Get the user who restored the performance review
     */
    public function restorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }

    /**
     * Get the performance score attribute
     * Fixed: Now returns float instead of string
     */
    public function getPerformanceScoreAttribute(): float
    {
        // If overall_score is already set, return it
        if (isset($this->attributes['overall_score']) && is_numeric($this->attributes['overall_score'])) {
            return (float) $this->attributes['overall_score'];
        }

        // Calculate score from competency scores if available
        if (!empty($this->competency_scores) && is_array($this->competency_scores)) {
            $totalScore = 0;
            $count = 0;
            
            foreach ($this->competency_scores as $score) {
                if (is_numeric($score)) {
                    $totalScore += (float) $score;
                    $count++;
                }
            }
            
            if ($count > 0) {
                return round($totalScore / $count, 2);
            }
        }

        // Calculate score from individual rating categories
        $ratings = [
            'behavioral_ratings' => $this->behavioral_ratings,
            'technical_ratings' => $this->technical_ratings,
            'leadership_ratings' => $this->leadership_ratings,
            'teamwork_ratings' => $this->teamwork_ratings,
            'communication_ratings' => $this->communication_ratings,
            'problem_solving_ratings' => $this->problem_solving_ratings,
            'initiative_ratings' => $this->initiative_ratings,
            'reliability_ratings' => $this->reliability_ratings,
            'adaptability_ratings' => $this->adaptability_ratings,
        ];

        $totalScore = 0;
        $count = 0;

        foreach ($ratings as $ratingType => $rating) {
            if (!empty($rating) && is_array($rating)) {
                foreach ($rating as $score) {
                    if (is_numeric($score)) {
                        $totalScore += (float) $score;
                        $count++;
                    }
                }
            }
        }

        if ($count > 0) {
            return round($totalScore / $count, 2);
        }

        // Default score if no ratings available
        return 0.0;
    }

    /**
     * Get the performance level text attribute
     */
    public function getPerformanceLevelTextAttribute(): string
    {
        return match($this->performance_level) {
            'excellent' => 'Excellent',
            'good' => 'Good',
            'satisfactory' => 'Satisfactory',
            'needs_improvement' => 'Needs Improvement',
            'unsatisfactory' => 'Unsatisfactory',
            default => 'Not Specified'
        };
    }

    /**
     * Get the status text attribute
     */
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Submitted',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'under_review' => 'Under Review',
            default => 'Unknown'
        };
    }

    /**
     * Get the review type text attribute
     */
    public function getReviewTypeTextAttribute(): string
    {
        return match($this->review_type) {
            'annual' => 'Annual Review',
            'quarterly' => 'Quarterly Review',
            'monthly' => 'Monthly Review',
            'probation' => 'Probation Review',
            'promotion' => 'Promotion Review',
            'exit' => 'Exit Review',
            'project' => 'Project Review',
            default => 'Unknown Review Type'
        };
    }

    /**
     * Get days until next review attribute
     */
    public function getDaysUntilNextReviewAttribute(): int
    {
        if (!$this->next_review_date) {
            return 0;
        }

        $nextReview = Carbon::parse($this->next_review_date);
        $today = Carbon::today();
        
        return (int) $today->diffInDays($nextReview, false);
    }

    /**
     * Get is overdue attribute
     */
    public function getIsOverdueAttribute(): bool
    {
        if (!$this->next_review_date) {
            return false;
        }

        $nextReview = Carbon::parse($this->next_review_date);
        $today = Carbon::today();
        
        return $today->isAfter($nextReview);
    }

    /**
     * Get can edit attribute
     */
    public function getCanEditAttribute(): bool
    {
        $user = auth()->user();
        
        if (!$user || !$user->hrEmployee) {
            return false;
        }

        $role = $user->hrEmployee->hr_role;
        
        // HR team can edit any performance review
        if ($role === 'hr_team') {
            return true;
        }

        // Managers can edit reviews in their department
        if ($role === 'manager' && $this->employee) {
            return $user->hrEmployee->department_id === $this->employee->department_id;
        }

        // Employees can edit their own reviews if they're drafts
        if ($role === 'employee' && $this->employee) {
            return $user->id === $this->employee->user_id && $this->status === 'draft';
        }

        return false;
    }

    /**
     * Get can approve attribute
     */
    public function getCanApproveAttribute(): bool
    {
        $user = auth()->user();
        
        if (!$user || !$user->hrEmployee) {
            return false;
        }

        $role = $user->hrEmployee->hr_role;
        
        // Only HR team and managers can approve
        if (!in_array($role, ['hr_team', 'manager'])) {
            return false;
        }

        // Can only approve submitted reviews
        if ($this->status !== 'submitted') {
            return false;
        }

        // Managers can only approve reviews in their department
        if ($role === 'manager' && $this->employee) {
            return $user->hrEmployee->department_id === $this->employee->department_id;
        }

        return $role === 'hr_team';
    }

    /**
     * Get can submit attribute
     */
    public function getCanSubmitAttribute(): bool
    {
        $user = auth()->user();
        
        if (!$user || !$user->hrEmployee) {
            return false;
        }

        $role = $user->hrEmployee->hr_role;
        
        // Only HR team and managers can submit for review
        if (!in_array($role, ['hr_team', 'manager'])) {
            return false;
        }

        // Can only submit draft reviews
        if ($this->status !== 'draft') {
            return false;
        }

        // Managers can only submit reviews in their department
        if ($role === 'manager' && $this->employee) {
            return $user->hrEmployee->department_id === $this->employee->department_id;
        }

        return $role === 'hr_team';
    }

    /**
     * Scope for active performance reviews
     */
    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'deleted');
    }

    /**
     * Scope for pending performance reviews
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', ['draft', 'submitted']);
    }

    /**
     * Scope for completed performance reviews
     */
    public function scopeCompleted($query)
    {
        return $query->whereIn('status', ['approved', 'rejected']);
    }

    /**
     * Scope for overdue performance reviews
     */
    public function scopeOverdue($query)
    {
        return $query->where('next_review_date', '<', Carbon::today());
    }

    /**
     * Scope for performance reviews by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope for performance reviews by reviewer
     */
    public function scopeByReviewer($query, $reviewerId)
    {
        return $query->where('reviewer_id', $reviewerId);
    }

    /**
     * Scope for performance reviews by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->whereHas('employee', function($q) use ($departmentId) {
            $q->where('department_id', $departmentId);
        });
    }

    /**
     * Scope for performance reviews by review type
     */
    public function scopeByReviewType($query, $reviewType)
    {
        return $query->where('review_type', $reviewType);
    }

    /**
     * Scope for performance reviews by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for performance reviews by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('review_date', [$startDate, $endDate]);
    }

    /**
     * Scope for performance reviews by performance level
     */
    public function scopeByPerformanceLevel($query, $level)
    {
        return $query->where('performance_level', $level);
    }

    /**
     * Scope for self assessments
     */
    public function scopeSelfAssessments($query)
    {
        return $query->where('is_self_assessment', true);
    }

    /**
     * Scope for peer reviews
     */
    public function scopePeerReviews($query)
    {
        return $query->where('is_peer_review', true);
    }

    /**
     * Scope for 360-degree reviews
     */
    public function scope360Degree($query)
    {
        return $query->where('is_360_degree', true);
    }

    /**
     * Get the average rating from all competency scores
     */
    public function getAverageCompetencyScore(): float
    {
        if (empty($this->competency_scores) || !is_array($this->competency_scores)) {
            return 0.0;
        }

        $totalScore = 0;
        $count = 0;

        foreach ($this->competency_scores as $score) {
            if (is_numeric($score)) {
                $totalScore += (float) $score;
                $count++;
            }
        }

        return $count > 0 ? round($totalScore / $count, 2) : 0.0;
    }

    /**
     * Get the highest competency score
     */
    public function getHighestCompetencyScore(): float
    {
        if (empty($this->competency_scores) || !is_array($this->competency_scores)) {
            return 0.0;
        }

        $scores = array_filter($this->competency_scores, 'is_numeric');
        return !empty($scores) ? (float) max($scores) : 0.0;
    }

    /**
     * Get the lowest competency score
     */
    public function getLowestCompetencyScore(): float
    {
        if (empty($this->competency_scores) || !is_array($this->competency_scores)) {
            return 0.0;
        }

        $scores = array_filter($this->competency_scores, 'is_numeric');
        return !empty($scores) ? (float) min($scores) : 0.0;
    }

    /**
     * Check if performance review is editable
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'submitted']);
    }

    /**
     * Check if performance review is deletable
     */
    public function isDeletable(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if performance review can be submitted
     */
    public function canBeSubmitted(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if performance review can be approved
     */
    public function canBeApproved(): bool
    {
        return $this->status === 'submitted';
    }

    /**
     * Check if performance review can be rejected
     */
    public function canBeRejected(): bool
    {
        return $this->status === 'submitted';
    }

    /**
     * Get the performance level color class
     */
    public function getPerformanceLevelColor(): string
    {
        return match($this->performance_level) {
            'excellent' => 'success',
            'good' => 'info',
            'satisfactory' => 'warning',
            'needs_improvement' => 'danger',
            'unsatisfactory' => 'dark',
            default => 'secondary'
        };
    }

    /**
     * Get the status color class
     */
    public function getStatusColor(): string
    {
        return match($this->status) {
            'draft' => 'secondary',
            'submitted' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            'under_review' => 'info',
            default => 'light'
        };
    }

    /**
     * Get the review type color class
     */
    public function getReviewTypeColor(): string
    {
        return match($this->review_type) {
            'annual' => 'primary',
            'quarterly' => 'info',
            'monthly' => 'success',
            'probation' => 'warning',
            'promotion' => 'success',
            'exit' => 'danger',
            'project' => 'secondary',
            default => 'light'
        };
    }

    /**
     * Get the next review date in a human-readable format
     */
    public function getNextReviewDateText(): string
    {
        if (!$this->next_review_date) {
            return 'Not scheduled';
        }

        $nextReview = Carbon::parse($this->next_review_date);
        $today = Carbon::today();
        
        if ($today->isAfter($nextReview)) {
            return 'Overdue by ' . $today->diffForHumans($nextReview);
        }
        
        if ($today->isSameDay($nextReview)) {
            return 'Today';
        }
        
        return 'In ' . $today->diffForHumans($nextReview);
    }

    /**
     * Get the review date in a human-readable format
     */
    public function getReviewDateText(): string
    {
        if (!$this->review_date) {
            return 'Not reviewed';
        }

        $reviewDate = Carbon::parse($this->review_date);
        $today = Carbon::today();
        
        return $reviewDate->diffForHumans($today);
    }

    /**
     * Get the performance summary for display
     */
    public function getPerformanceSummary(): string
    {
        $score = $this->performance_score;
        $level = $this->performance_level_text;
        
        if ($score >= 4.5) {
            return "Outstanding performance with a score of {$score}. {$level} level achieved.";
        } elseif ($score >= 4.0) {
            return "Excellent performance with a score of {$score}. {$level} level achieved.";
        } elseif ($score >= 3.5) {
            return "Good performance with a score of {$score}. {$level} level achieved.";
        } elseif ($score >= 3.0) {
            return "Satisfactory performance with a score of {$score}. {$level} level achieved.";
        } elseif ($score >= 2.0) {
            return "Performance needs improvement with a score of {$score}. {$level} level.";
        } else {
            return "Unsatisfactory performance with a score of {$score}. {$level} level.";
        }
    }

    /**
     * Get the development recommendations summary
     */
    public function getDevelopmentSummary(): string
    {
        $recommendations = [];
        
        if (!empty($this->training_recommendations)) {
            $recommendations[] = 'Training: ' . implode(', ', $this->training_recommendations);
        }
        
        if (!empty($this->development_plan)) {
            $recommendations[] = 'Development: ' . implode(', ', $this->development_plan);
        }
        
        if (!empty($this->improvement_areas)) {
            $recommendations[] = 'Improvement: ' . implode(', ', $this->improvement_areas);
        }
        
        return !empty($recommendations) ? implode('. ', $recommendations) : 'No specific recommendations.';
    }
}
