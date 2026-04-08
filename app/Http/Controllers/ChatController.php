<?php

namespace App\Http\Controllers;

use App\Message;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;
use App\User;
use App\Events\MessageSent;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\ApiBaseController as ApiBaseController;


class ChatController extends ApiBaseController
{
    public function sendMessage(Request $request)
    {
        log::info("start chat");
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
        log::info("sender",[$user]);
        $receiver = User::findOrFail($request->input('receiver_id'));
        log::info("rec",[$receiver]);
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
    public function getChatHistoryByReceiver($receiver_id)
    {
        $messages = Message::where('receiver_id', $receiver_id)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'message', 'sender_id', 'receiver_id', 'sender_name', 'receiver_name', 'created_at']);
        return $this->sendOK($messages, "successfully get data", 200);
    }
}
