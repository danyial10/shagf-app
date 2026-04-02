<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;
use App\ServiceProviderSlot;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/
//Broadcast::channel('trainer.session.{sessionId}', function ($user, $sessionId) {
//    log::info("channele");
//    // return true if the authenticated user can join this channel
//    return (int)$user->id === (int)Session::find($sessionId)->trainer_id;
//});

//Broadcast::channel('trainer.session.{sessionId}', function ($user, $sessionId) {
//    // Allow this user to subscribe if they are the trainer or customer
//    return true; // for testing; later add real permission logic
//});
Broadcast::channel('trainer.session.{sessionId}', function ($user, $sessionId) {
    return $user !== null;
});

//
//Broadcast::channel('trainer.session.{sessionId}', function ($user, $sessionId) {
//    Log::info('Unauthorized channel access', [
//        'user_id' => $user->id,
//        'session_id' => $sessionId
//    ]);
//    // Validate if user is customer or trainer for this session
//    $slot = ServiceProviderSlot::where('id', $sessionId)
//        ->where(function ($q) use ($user) {
//            $q->where('user_id', $user->id)
//                ->orWhere('service_provider_id', $user->id);
//        })
//        ->first();
//
//    if (!$slot) {
//        Log::warning('Unauthorized channel access', [
//            'user_id' => $user->id,
//            'session_id' => $sessionId
//        ]);
//        return false;
//    }
//
//    // Return user data (optional, used in presence channel if needed)
//    return [
//        'user_id' => $user->id,
//        'role'    => ($slot->user_id == $user->id) ? 'customer' : 'trainer'
//    ];
//});

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
