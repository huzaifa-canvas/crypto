<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Jab koi aapki post par comment kare (post_reply) ya aapke comment ka reply kare (comment_reply).
 * Database mein save hoti hai (app ki notifications list) + FCM push (agar configured ho).
 *
 * ShouldQueue: abhi QUEUE_CONNECTION=sync hai to foran chalegi. Baad mein "database" queue
 * + `php artisan queue:work` lagayenge to comment API aur fast ho jayegi.
 */
class ForumReplyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const POST_REPLY = 'post_reply';
    public const COMMENT_REPLY = 'comment_reply';

    public function __construct(public Comment $comment, public string $kind)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /** notifications.type = "community.post_reply" → app ka "Community" tab */
    public function databaseType(object $notifiable): string
    {
        return 'community.' . $this->kind;
    }

    public function toArray(object $notifiable): array
    {
        $comment = $this->comment->loadMissing('user', 'post:id,title,community_id');
        $actor = $comment->user;
        $actorName = $actor ? trim($actor->first_name . ' ' . $actor->last_name) : 'Someone';

        return [
            'category'     => 'community',
            'type'         => $this->kind,
            'title'        => $this->kind === self::POST_REPLY
                ? "{$actorName} commented on your post"
                : "{$actorName} replied to your comment",
            'body'         => Str::limit(strip_tags($comment->body), 120),
            'post_id'      => $comment->post_id,
            'post_title'   => $comment->post?->title,
            'community_id' => $comment->post?->community_id,
            'comment_id'   => $comment->id,
            'parent_id'    => $comment->parent_id,
            'actor'        => $actor ? [
                'id'            => $actor->id,
                'name'          => $actorName,
                'profile_image' => $actor->profile_image ? asset($actor->profile_image) : null,
            ] : null,
        ];
    }

    public function toFcm(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body'  => $data['body'],
            'data'  => [
                'type'         => $data['type'],
                'post_id'      => $data['post_id'],
                'comment_id'   => $data['comment_id'],
                'community_id' => $data['community_id'],
            ],
        ];
    }
}
