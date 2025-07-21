<?php

namespace App\Http\Controllers;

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
        $receiverId = $request->input('trainer_id');

        // Validate receiver type
        $receiver = User::find($receiverId);

//        log::info("is receiver",[$receiver]);
//        log::info("is customer",[$user->isCustomer()]);
//        log::info("is isTrainer",[$user->isTrainer()]);
//        if ($user->isCustomer() && !$receiver->isTrainer()) {
//            return response()->json(['error' => 'Customers can only chat with trainers'], 403);
//        }
//        if ($user->isTrainer() && !$receiver->isCustomer()) {
//            return response()->json(['error' => 'Trainers can only chat with customers'], 403);
//        }

        $message = $user->sentMessages()->create([
            'message' => $request->input('message'),
            'receiver_id' => $receiverId,
        ]);

        broadcast(new MessageSent($user, $message))->toOthers();

        return ['status' => 'Message Sent susss!'];
    }
}
