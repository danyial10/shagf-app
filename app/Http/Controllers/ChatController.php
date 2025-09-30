<?php

namespace App\Http\Controllers;

use App\Message;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;
use App\User;
use App\Events\MessageSent;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message'     => 'required|string',
            'receiver_id' => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $user = JWTAuth::parseToken()->toUser();
        $receiver = User::findOrFail($request->input('receiver_id'));
        $senderName = $this->getUserName($user);
        $receiverName = $this->getUserName($receiver);
        $message= new Message();
        $message->message= $request->input('message');
        $message->sender_id= $user->id;
        $message->receiver_id= $receiver->id;
        $message->sender_name   = $senderName;
        $message->receiver_name = $receiverName;
        $message->save();

        broadcast(new MessageSent($user, $message))->toOthers();

        return response()->json([
            'status' => 'Message Sent Successfully!',
            'message' => $message
        ]);
    }

    private function getUserName(User $user)
    {
        if ($user->type == 6) {
            return optional($user->userprofile)->name;
        } elseif ($user->type == 7) {
            return optional($user->serviceProviderProfile)->name;
        }
        return null;
    }
}
