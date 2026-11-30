<?php

namespace App\Http\Resources\Forum;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Post/comment ke author ka chhota profile. */
class ForumUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => trim($this->first_name . ' ' . $this->last_name),
            'profile_image' => $this->profile_image ? asset($this->profile_image) : null,
        ];
    }

    /** Author ka account delete ho gaya ho to null aata hai, app "[deleted]" dikhaye. */
    public static function orDeleted($user): ?array
    {
        return $user ? (new static($user))->resolve() : null;
    }
}
