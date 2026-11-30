<?php

namespace App\Http\Resources\Forum;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $role = $this->viewer_role;

        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'slug'          => $this->slug,
            'description'   => $this->description,
            'rules'         => $this->rules,
            'icon'          => $this->icon ? asset($this->icon) : null,
            'banner'        => $this->banner ? asset($this->banner) : null,
            'members_count' => $this->members_count,
            'posts_count'   => $this->posts_count,
            'is_member'     => $role !== null,
            'my_role'       => $role, // owner | moderator | member | null
            'can_moderate'  => in_array($role, ['owner', 'moderator'], true),
            'creator'       => $this->whenLoaded('creator', fn () => ForumUserResource::orDeleted($this->creator)),
            'moderators'    => $this->whenLoaded('moderators', fn () => $this->moderators->map(fn ($u) => [
                ...ForumUserResource::orDeleted($u),
                'role' => $u->pivot->role,
            ])),
            'created_at'    => $this->created_at,
        ];
    }
}
