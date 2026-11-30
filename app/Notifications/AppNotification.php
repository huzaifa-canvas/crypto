<?php

namespace App\Notifications;

use App\Support\Media;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * App ki aam notifications (course, consultation, referral, general).
 * `notifications.type` column = "{category}.{kind}" (e.g. "consults.reminder"), is se
 * app ke tabs (All / Courses / Consults / Community) filter hote hain.
 *
 * Example:
 *   $user->notify(new AppNotification('consults', 'booked', 'Session booked', 'Your session with Alex is confirmed', [
 *       'booking_id' => 5,
 *   ]));
 */
class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const CATEGORIES = ['courses', 'consults', 'community', 'referral', 'general'];

    public function __construct(
        public string $category,
        public string $kind,
        public string $title,
        public string $body,
        public array $data = [],
        public ?string $image = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->category . '.' . $this->kind;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'type'     => $this->kind,
            'title'    => $this->title,
            'body'     => $this->body,
            'image'    => $this->image ? Media::url($this->image) : null,
            ...$this->data,
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body,
            'data'  => array_merge(
                array_filter($this->data, fn ($v) => is_scalar($v)),
                ['category' => $this->category, 'type' => $this->kind]
            ),
        ];
    }
}
