<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Support\Facades\Log;

class TrainerLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $latitude;
    public $longitude;
    public $sessionId;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($userId, $latitude, $longitude, $sessionId)
    {
        $this->userId = $userId;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->sessionId = $sessionId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
//        log::info("broadcast",[$this->userId]);
//        return new PrivateChannel('trainer.session');
//        return new Channel('trainer-location.' . $this->userId);
        return new PrivateChannel('trainer.session.' . $this->sessionId);

    }

    public function broadcastAs()
    {
        log::info("broadcastAs");
        return 'location.updated';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith()
    {
        return [
            'trainer_id' => $this->userId,
            'latitude'   => $this->latitude,
            'longitude'  => $this->longitude,
            'session_id' => $this->sessionId,
        ];
    }
}