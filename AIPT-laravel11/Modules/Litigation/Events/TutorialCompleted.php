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

class TutorialCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $user;
    public $completedAt;
    public $totalTimeSpent;

    /**
     * Create a new event instance.
     *
     * @param User $user
     * @param int $totalTimeSpent
     */
    public function __construct(User $user, int $totalTimeSpent = 0)
    {
        $this->user = $user;
        $this->completedAt = now();
        $this->totalTimeSpent = $totalTimeSpent;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('tutorial-completed.' . $this->user->id);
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
            'completed_at' => $this->completedAt->toISOString(),
            'total_time_spent' => $this->totalTimeSpent,
            'message' => 'Congratulations! You have completed the tutorial.'
        ];
    }

    /**
     * Get the broadcast event name.
     *
     * @return string
     */
    public function broadcastAs()
    {
        return 'tutorial.completed';
    }
}
