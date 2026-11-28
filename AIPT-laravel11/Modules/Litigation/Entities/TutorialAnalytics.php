<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TutorialAnalytics extends Model
{
    use HasFactory;

    protected $table = 'tutorial_analytics';
    
    protected $fillable = [
        'total_sessions',
        'total_completions',
        'average_completion_time',
        'most_popular_step',
        'drop_off_points',
        'user_engagement',
        'completion_rates_by_step',
        'time_spent_by_step',
        'last_updated'
    ];

    protected $casts = [
        'total_sessions' => 'integer',
        'total_completions' => 'integer',
        'average_completion_time' => 'integer',
        'drop_off_points' => 'array',
        'user_engagement' => 'array',
        'completion_rates_by_step' => 'array',
        'time_spent_by_step' => 'array',
        'last_updated' => 'datetime'
    ];

    /**
     * Get completion rate
     */
    public function getCompletionRateAttribute()
    {
        return $this->total_sessions > 0 ? 
            round(($this->total_completions / $this->total_sessions) * 100, 2) : 0;
    }

    /**
     * Get formatted average completion time
     */
    public function getFormattedAverageCompletionTimeAttribute()
    {
        $minutes = $this->average_completion_time;
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0) {
            return "{$hours}h {$remainingMinutes}m";
        }

        return "{$minutes}m";
    }

    /**
     * Get most popular step name
     */
    public function getMostPopularStepNameAttribute()
    {
        if (!$this->most_popular_step) {
            return 'N/A';
        }

        $step = TutorialStep::find($this->most_popular_step);
        return $step ? $step->title : 'Unknown';
    }

    /**
     * Get engagement level
     */
    public function getEngagementLevelAttribute()
    {
        $rate = $this->completion_rate;
        
        if ($rate >= 80) {
            return 'High';
        } elseif ($rate >= 60) {
            return 'Medium';
        } elseif ($rate >= 40) {
            return 'Low';
        } else {
            return 'Very Low';
        }
    }

    /**
     * Get engagement badge class
     */
    public function getEngagementBadgeClassAttribute()
    {
        switch ($this->engagement_level) {
            case 'High':
                return 'badge-success';
            case 'Medium':
                return 'badge-warning';
            case 'Low':
                return 'badge-danger';
            default:
                return 'badge-secondary';
        }
    }

    /**
     * Get top drop-off points
     */
    public function getTopDropOffPointsAttribute()
    {
        if (!is_array($this->drop_off_points)) {
            return [];
        }

        arsort($this->drop_off_points);
        return array_slice($this->drop_off_points, 0, 5, true);
    }

    /**
     * Get engagement trends
     */
    public function getEngagementTrendsAttribute()
    {
        if (!is_array($this->user_engagement)) {
            return [];
        }

        return $this->user_engagement;
    }

    /**
     * Get step performance data
     */
    public function getStepPerformanceDataAttribute()
    {
        return [
            'completion_rates' => $this->completion_rates_by_step ?? [],
            'time_spent' => $this->time_spent_by_step ?? []
        ];
    }

    /**
     * Get analytics summary
     */
    public function getSummaryAttribute()
    {
        return [
            'total_sessions' => $this->total_sessions,
            'total_completions' => $this->total_completions,
            'completion_rate' => $this->completion_rate,
            'average_completion_time' => $this->formatted_average_completion_time,
            'most_popular_step' => $this->most_popular_step_name,
            'engagement_level' => $this->engagement_level,
            'last_updated' => $this->last_updated?->format('Y-m-d H:i:s')
        ];
    }

    /**
     * Update analytics data
     */
    public function updateAnalytics($data)
    {
        $this->update(array_merge($data, [
            'last_updated' => now()
        ]));
    }

    /**
     * Increment session count
     */
    public function incrementSessions()
    {
        $this->increment('total_sessions');
        $this->update(['last_updated' => now()]);
    }

    /**
     * Increment completion count
     */
    public function incrementCompletions()
    {
        $this->increment('total_completions');
        $this->update(['last_updated' => now()]);
    }

    /**
     * Update average completion time
     */
    public function updateAverageCompletionTime($newTime)
    {
        $currentAvg = $this->average_completion_time;
        $totalCompletions = $this->total_completions;
        
        if ($totalCompletions > 0) {
            $newAvg = (($currentAvg * $totalCompletions) + $newTime) / ($totalCompletions + 1);
            $this->update([
                'average_completion_time' => round($newAvg),
                'last_updated' => now()
            ]);
        }
    }

    /**
     * Update drop-off points
     */
    public function updateDropOffPoints($stepId, $count = 1)
    {
        $dropOffPoints = $this->drop_off_points ?? [];
        $dropOffPoints[$stepId] = ($dropOffPoints[$stepId] ?? 0) + $count;
        
        $this->update([
            'drop_off_points' => $dropOffPoints,
            'last_updated' => now()
        ]);
    }

    /**
     * Update user engagement data
     */
    public function updateUserEngagement($date, $data)
    {
        $engagement = $this->user_engagement ?? [];
        $engagement[$date] = $data;
        
        $this->update([
            'user_engagement' => $engagement,
            'last_updated' => now()
        ]);
    }

    /**
     * Update step completion rates
     */
    public function updateStepCompletionRates($stepId, $rate)
    {
        $rates = $this->completion_rates_by_step ?? [];
        $rates[$stepId] = $rate;
        
        $this->update([
            'completion_rates_by_step' => $rates,
            'last_updated' => now()
        ]);
    }

    /**
     * Update step time spent data
     */
    public function updateStepTimeSpent($stepId, $time)
    {
        $times = $this->time_spent_by_step ?? [];
        $times[$stepId] = $time;
        
        $this->update([
            'time_spent_by_step' => $times,
            'last_updated' => now()
        ]);
    }

    /**
     * Get analytics for dashboard
     */
    public function getDashboardData()
    {
        return [
            'sessions' => $this->total_sessions,
            'completions' => $this->total_completions,
            'completion_rate' => $this->completion_rate,
            'avg_time' => $this->formatted_average_completion_time,
            'engagement' => $this->engagement_level,
            'trends' => $this->engagement_trends,
            'drop_offs' => $this->top_drop_off_points
        ];
    }

    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\TutorialAnalyticsFactory::new();
    }
}
