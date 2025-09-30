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

Broadcast::channel('shagf-chat-app.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('shagf-chat-app.{conversationId}', function ($user, $conversationId) {
    [$id1, $id2] = explode('.', $conversationId);

    return (int) $user->id === (int) $id1 || (int) $user->id === (int) $id2;
});