<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public static function send(
        User $account,
        string $type,
        string $title,
        string $body,
        ?int $referenceId = null
    ): Notification {
        return Notification::create([
            'account_id' => $account->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'reference_id' => $referenceId,
            'is_read' => false,
            'created_at' => now(),
        ]);
    }
}
