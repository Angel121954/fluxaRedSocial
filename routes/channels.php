<?php

declare(strict_types=1);

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('messages.{conversationId}', function ($user, int $conversationId) {
    return Conversation::where('id', $conversationId)
        ->where(function ($q) use ($user) {
            $q->where('user_a_id', $user->id)
                ->orWhere('user_b_id', $user->id);
        })
        ->exists();
});

Broadcast::channel('messages.user.{userId}', function ($user, int $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('notifications.{userId}', function ($user, int $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('user.privacy.{userId}', function ($user, int $userId) {
    if ((int) $user->id === (int) $userId) {
        return true;
    }

    return $user->blockedUsers()->where('blocked_id', $userId)->doesntExist()
        && $user->blockedBy()->where('blocker_id', $userId)->doesntExist();
});

Broadcast::channel('user.follow.{userId}', function ($user, int $userId) {
    if ((int) $user->id === (int) $userId) {
        return true;
    }

    return $user->blockedUsers()->where('blocked_id', $userId)->doesntExist()
        && $user->blockedBy()->where('blocker_id', $userId)->doesntExist();
});

Broadcast::channel('user.banned.{userId}', function ($user, int $userId) {
    return (int) $user->id === (int) $userId;
});
