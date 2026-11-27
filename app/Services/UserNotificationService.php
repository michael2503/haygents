<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;

class UserNotificationService
{
    public function notify(User $user, string $type, string $title, string $message, array $data = []): UserNotification
    {
        return UserNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => json_encode($data),
        ]);
    }

    public function notifyById(?int $userId, string $type, string $title, string $message, array $data = []): ?UserNotification
    {
        if (!$userId) {
            return null;
        }

        $user = User::find($userId);
        if (!$user) {
            return null;
        }

        return $this->notify($user, $type, $title, $message, $data);
    }

    /**
     * @param iterable<User> $users
     */
    public function notifyMany(iterable $users, string $type, string $title, string $message, array $data = []): void
    {
        $seen = [];
        foreach ($users as $user) {
            if (!$user instanceof User || isset($seen[$user->id])) {
                continue;
            }
            $seen[$user->id] = true;
            $this->notify($user, $type, $title, $message, $data);
        }
    }
}
