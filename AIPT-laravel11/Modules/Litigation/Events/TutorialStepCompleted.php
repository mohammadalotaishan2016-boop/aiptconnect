<?php

namespace Modules\Litigation\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class TutorialStepCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $user;
    public $stepId;
    public $stepTitle;
    public $timeSpent;
    public $completedAt;
    public $progressPercentage;

    /**
     * Create a new event instance.
     *
     * @param User $user
     * @param string $stepId
     * @param int $timeSpent
     * @param float $progressPercentage
     */
    public function __construct(User $user, string $stepId, int $timeSpent = 0, float $progressPercentage = 0)
    {
        $this->user = $user;
        $this->stepId = $stepId;
        $this->stepTitle = $this->getStepTitle($stepId);
        $this->timeSpent = $timeSpent;
        $this->completedAt = now();
        $this->progressPercentage = $progressPercentage;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('tutorial-step-completed.' . $this->user->id);
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith()
    {
        return [
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
            'step_id' => $this->stepId,
            'step_title' => $this->stepTitle,
            'time_spent' => $this->timeSpent,
            'progress_percentage' => $this->progressPercentage,
            'completed_at' => $this->completedAt->toISOString(),
            'message' => "Step '{$this->stepTitle}' completed successfully!"
        ];
    }

    /**
     * Get the broadcast event name.
     *
     * @return string
     */
    public function broadcastAs()
    {
        return 'tutorial.step.completed';
    }

    /**
     * Get step title from step ID
     *
     * @param string $stepId
     * @return string
     */
    private function getStepTitle(string $stepId): string
    {
        $stepTitles = [
            'welcome' => 'Welcome to Litigation Module',
            'dashboard' => 'Dashboard Overview',
            'cases_list' => 'Cases Management',
            'create_case' => 'Creating a New Case',
            'edit_case' => 'Editing Case Details',
            'case_actions' => 'Case Actions & Activities',
            'audit_logs' => 'Case Activity Log',
            'reports' => 'Reports & Analytics',
            'procedure_report' => 'Next Procedure Date Report',
            'completion' => 'Tutorial Complete!'
        ];

        return $stepTitles[$stepId] ?? 'Unknown Step';
    }
}
