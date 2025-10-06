<?php

use Illuminate\Support\Facades\Log;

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

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

//Broadcast::channel('test .{id}', function ($user, $id) {
//    return (int) $user->id === (int) $id;
//});

//Broadcast::channel('shagf-chat-app.{conversationId}', function ($user, $conversationId) {
//    [$id1, $id2] = explode('.', $conversationId);
//
//    return (int) $user->id === (int) $id1 || (int) $user->id === (int) $id2;
//});

//Broadcast::channel('shagf-chat-app.{from_user_id}.{to_user_id}', function ($user, $from_user_id, $to_user_id) {
//    return (int) $user->id === (int) $from_user_id || (int) $user->id === (int) $to_user_id;
//});
Broadcast::channel('shagf-chat-app.{sender_id}', function ($user, $sender_id) {
    Log::info('Authorize channel check:', [
        'auth_user' => $user->id,
        'sender_channel_id' => $sender_id
    ]);

    // Only the sender is allowed to join their own channel
    return (int) $user->id === (int) $sender_id;
});