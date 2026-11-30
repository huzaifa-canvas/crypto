<?php

namespace App\Http\Resources\Forum;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;

        return [
            'id'             => $this->id,
            'title'          => $this->title,
            'body'           => $this->body,
            'type'           => $this->type, // text | image | link
            'image'          => $this->image ? asset($this->image) : null,
            'link_url'       => $this->link_url,
            'score'          => $this->score,
            'upvotes'        => $this->upvotes,
            'downvotes'      => $this->downvotes,
            'comments_count' => $this->comments_count,
            'user_vote'      => (int) ($this->user_vote ?? 0), // 1 | -1 | 0
            'is_saved'       => (bool) ($this->is_saved ?? false),
            'is_owner'       => $userId !== null && (int) $this->user_id === $userId,
            'is_pinned'      => $this->is_pinned,
            'is_locked'      => $this->is_locked,
            'is_edited'      => $this->edited_at !== null,
            'author'         => $this->whenLoaded('user', fn () => ForumUserResource::orDeleted($this->user)),
            'community'      => $this->whenLoaded('community', fn () => $this->community ? [
                'id'   => $this->community->id,
                'name' => $this->community->name,
                'slug' => $this->community->slug,
                'icon' => $this->community->icon ? asset($this->community->icon) : null,
            ] : null),
            'created_at'     => $this->created_at,
            'edited_at'      => $this->edited_at,
        ];
    }
}
