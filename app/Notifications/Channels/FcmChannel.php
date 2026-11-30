<?php

namespace App\Notifications\Channels;

use App\Services\FcmService;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    public function __construct(private FcmService $fcm)
    {
    }

    public function send($notifiable, Notification $notification): void
    {
        // User ne app settings mein push band kiya ho to sirf in-app (database) notification
        if (($notifiable->push_notifications ?? true) === false) {
            return;
        }

        if (!$this->fcm->isConfigured() || !method_exists($notification, 'toFcm')) {
            return;
        }

        $tokens = (array) $notifiable->routeNotificationFor('fcm', $notification);
        if (empty($tokens)) {
            return;
        }

        $message = $notification->toFcm($notifiable);

        $this->fcm->sendToTokens(
            $tokens,
            $message['title'],
            $message['body'],
            array_merge($message['data'] ?? [], ['notification_id' => $notification->id])
        );
    }
}
