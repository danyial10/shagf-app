<?php

namespace App\Http\Controllers;

use App\Message;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;
use App\User;
use App\Events\MessageSent;

class ChatController extends Controller
{
    public function sendMessage(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        log::info("start chating",[$user]);
        $receiverId = $request->input('receiver_id');
        log::info("receiverId test",[$receiverId]);

        $message= new Message();
        $message->message= $request->input('message');
        $message->sender_id= $user->id;
        $message->receiver_id= $receiverId;
        $message->save();

        broadcast(new MessageSent($user, $message))->toOthers();

        return response()->json([
            'status' => 'Message Sent Successfully!',
            'message' => $message
        ]);
    }
}
