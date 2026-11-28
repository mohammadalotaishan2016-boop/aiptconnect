<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class TutorialProgress extends Model
{
    use HasFactory;

    protected $table = 'tutorial_progress';
    
    protected $fillable = [
        'user_id',
        'step_id',
        'completed',
        'time_spent',
        'notes',
        'last_accessed',
        'started_at',
        'completed_at'
    ];

    protected $casts = [
        'completed' => 'boolean',
        'time_spent' => 'integer',
        'last_accessed' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the user that owns the tutorial progress
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Get the tutorial step
     */
    public function step()
    {
        return $this->belongsTo(TutorialStep::class, 'step_id', 'id');
    }

    /**
     * Scope for completed steps
     */
    public function scopeCompleted($query)
    {
        return $query->where('completed', true);
    }

    /**
     * Scope for incomplete steps
     */
    public function scopeIncomplete($query)
    {
        return $query->where('completed', false);
    }

    /**
     * Scope for specific user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for specific step
     */
    public function scopeForStep($query, $stepId)
    {
        return $query->where('step_id', $stepId);
    }

    /**
     * Get formatted time spent
     */
    public function getFormattedTimeSpentAttribute()
    {
        $minutes = $this->time_spent;
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0) {
            return "{$hours}h {$remainingMinutes}m";
        }

        return "{$remainingMinutes}m";
    }

    /**
     * Get completion status badge
     */
    public function getCompletionBadgeAttribute()
    {
        return $this->completed ? 'success' : 'warning';
    }

    /**
     * Get completion status text
     */
    public function getCompletionStatusAttribute()
    {
        return $this->completed ? 'Completed' : 'In Progress';
    }

    /**
     * Check if step was completed recently
     */
    public function isRecentlyCompleted($minutes = 5)
    {
        return $this->completed && 
               $this->completed_at && 
               (int) $this->completed_at->diffInMinutes(now(), true) <= $minutes;
    }

    /**
     * Get time since last access
     */
    public function getTimeSinceLastAccessAttribute()
    {
        if (!$this->last_accessed) {
            return 'Never';
        }

        return $this->last_accessed->diffForHumans();
    }

    /**
     * Mark as completed
     */
    public function markAsCompleted()
    {
        $this->update([
            'completed' => true,
            'completed_at' => now(),
            'last_accessed' => now()
        ]);
    }

    /**
     * Mark as incomplete
     */
    public function markAsIncomplete()
    {
        $this->update([
            'completed' => false,
            'completed_at' => null,
            'last_accessed' => now()
        ]);
    }

    /**
     * Add time spent
     */
    public function addTimeSpent($minutes)
    {
        $this->increment('time_spent', $minutes);
        $this->update(['last_accessed' => now()]);
    }

    /**
     * Reset progress
     */
    public function reset()
    {
        $this->update([
            'completed' => false,
            'time_spent' => 0,
            'notes' => null,
            'completed_at' => null,
            'last_accessed' => now()
        ]);
    }

    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\TutorialProgressFactory::new();
    }
}
