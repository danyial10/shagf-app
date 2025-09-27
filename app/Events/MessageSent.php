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
    public function broadcastOn1()
    {
        return new Channel('shagf-chat-app');
//        return new PrivateChannel('shagf-chat-app'. $this->message->receiver_id);
    }

    public function broadcastOn()
    {
        $conversationId = $this->getConversationId(
            $this->message->sender_id,
            $this->message->receiver_id
        );
        log::info("ccc",[$conversationId]);

        return new PrivateChannel("shagf-chat-app.{$conversationId}");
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

    private function getConversationId($user1, $user2)
    {
        // Always generate same ID regardless of order
        return $user1 < $user2 ? "{$user1}.{$user2}" : "{$user2}.{$user1}";
    }
}
