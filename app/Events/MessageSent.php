<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Facades\Log;
use App\User;
use App\Message;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public $user;
    public $message;

    public function __construct(User $user, Message $message)
    {
        $this->user = $user;
        $this->message = $message;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        $senderId = $this->message->sender_id;
        log::info("new sender",[$senderId]);
//        $user2 = $this->message->receiver_id;

        // Always order smallest → largest
//        $from_user_id = min($user1, $user2);
//        $to_user_id   = max($user1, $user2);
//        log::info("new format",[$from_user_id,$to_user_id]);
//        return new Channel('shagf-chat-app');
//        return new Channel("shagf-chat-app.{$from_user_id}.{$to_user_id}");
//        return new PrivateChannel("shagf-chat-app.{$from_user_id}.{$to_user_id}");
        return new PrivateChannel("shagf-chat-app.$senderId");

//        return new Channel('my-channel');
    }
    public function broadcastAs()
    {
//        return 'message.sent';
        return 'my-event';
    }

    public function broadcastWith()
    {
        $payload = [
            'message' => [
                'id'         => $this->message->id,
                'message'    => $this->message->message,
                'sender_id'  => $this->message->sender_id,
                'receiver_id'=> $this->message->receiver_id,
                'created_at' => $this->message->created_at->toDateTimeString(),
                'sender' => [
                    'id'   => $this->user->id,
                    'name' => $this->user->name,
                    'type' => $this->user->user_type
                ]
            ]
        ];
        log::info("Broadcast Payload:", $payload);

        return $payload;
    }
}
