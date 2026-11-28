<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TutorialStep extends Model
{
    use HasFactory;

    protected $table = 'tutorial_steps';
    
    protected $fillable = [
        'id',
        'title',
        'description',
        'type',
        'icon',
        'image',
        'next',
        'previous',
        'estimated_time',
        'difficulty',
        'order',
        'is_active',
        'features',
        'workflow',
        'step_by_step',
        'tips',
        'next_steps',
        'actions'
    ];

    protected $casts = [
        'estimated_time' => 'integer',
        'is_active' => 'boolean',
        'features' => 'array',
        'workflow' => 'array',
        'step_by_step' => 'array',
        'tips' => 'array',
        'next_steps' => 'array',
        'actions' => 'array',
        'order' => 'integer'
    ];

    /**
     * Get the progress records for this step
     */
    public function progress()
    {
        return $this->hasMany(TutorialProgress::class, 'step_id', 'id');
    }

    /**
     * Get completed progress records
     */
    public function completedProgress()
    {
        return $this->progress()->completed();
    }

    /**
     * Get incomplete progress records
     */
    public function incompleteProgress()
    {
        return $this->progress()->incomplete();
    }

    /**
     * Scope for active steps
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for specific difficulty
     */
    public function scopeOfDifficulty($query, $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    /**
     * Get completion rate for this step
     */
    public function getCompletionRateAttribute()
    {
        $totalAttempts = $this->progress()->count();
        $completedAttempts = $this->completedProgress()->count();

        return $totalAttempts > 0 ? round(($completedAttempts / $totalAttempts) * 100, 2) : 0;
    }

    /**
     * Get average time spent on this step
     */
    public function getAverageTimeSpentAttribute()
    {
        $avgTime = $this->progress()->avg('time_spent');
        return $avgTime ? round($avgTime, 2) : 0;
    }

    /**
     * Get total time spent on this step
     */
    public function getTotalTimeSpentAttribute()
    {
        return $this->progress()->sum('time_spent');
    }

    /**
     * Get difficulty badge class
     */
    public function getDifficultyBadgeClassAttribute()
    {
        switch ($this->difficulty) {
            case 'beginner':
                return 'badge-success';
            case 'intermediate':
                return 'badge-warning';
            case 'advanced':
                return 'badge-danger';
            default:
                return 'badge-secondary';
        }
    }

    /**
     * Get difficulty display name
     */
    public function getDifficultyDisplayAttribute()
    {
        return ucfirst($this->difficulty);
    }

    /**
     * Get formatted estimated time
     */
    public function getFormattedEstimatedTimeAttribute()
    {
        $minutes = $this->estimated_time;
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0) {
            return "{$hours}h {$remainingMinutes}m";
        }

        return "{$minutes}m";
    }

    /**
     * Get next step
     */
    public function getNextStepAttribute()
    {
        if (!$this->next) {
            return null;
        }

        return self::where('id', $this->next)->first();
    }

    /**
     * Get previous step
     */
    public function getPreviousStepAttribute()
    {
        if (!$this->previous) {
            return null;
        }

        return self::where('id', $this->previous)->first();
    }

    /**
     * Check if step has next step
     */
    public function hasNextStep()
    {
        return !is_null($this->next);
    }

    /**
     * Check if step has previous step
     */
    public function hasPreviousStep()
    {
        return !is_null($this->previous);
    }

    /**
     * Get step position in sequence
     */
    public function getPositionAttribute()
    {
        return $this->order ?? 0;
    }

    /**
     * Get step features count
     */
    public function getFeaturesCountAttribute()
    {
        return is_array($this->features) ? count($this->features) : 0;
    }

    /**
     * Get step tips count
     */
    public function getTipsCountAttribute()
    {
        return is_array($this->tips) ? count($this->tips) : 0;
    }

    /**
     * Check if step is first in sequence
     */
    public function isFirstStep()
    {
        return is_null($this->previous);
    }

    /**
     * Check if step is last in sequence
     */
    public function isLastStep()
    {
        return is_null($this->next);
    }

    /**
     * Get step statistics
     */
    public function getStatisticsAttribute()
    {
        return [
            'completion_rate' => $this->completion_rate,
            'average_time_spent' => $this->average_time_spent,
            'total_time_spent' => $this->total_time_spent,
            'total_attempts' => $this->progress()->count(),
            'completed_attempts' => $this->completedProgress()->count()
        ];
    }

    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\TutorialStepFactory::new();
    }
}
