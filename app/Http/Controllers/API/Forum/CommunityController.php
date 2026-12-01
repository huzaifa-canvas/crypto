<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Resources\Forum\CommunityResource;
use App\Http\Resources\Forum\ForumUserResource;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CommunityController extends ForumController
{
    /**
     * GET /forum/communities?search=&sort=popular|new&filter=all|joined|moderating
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $filter = $request->query('filter', 'all');

        $query = Community::active()->withViewer($userId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($filter === 'joined', fn ($q) => $q->whereHas('members', fn ($m) => $m->where('users.id', $userId)))
            ->when($filter === 'moderating', fn ($q) => $q->whereHas('members', fn ($m) => $m
                ->where('users.id', $userId)
                ->whereIn('community_members.role', [Community::ROLE_OWNER, Community::ROLE_MODERATOR])));

        $request->query('sort') === 'new'
            ? $query->latest('id')
            : $query->orderByDesc('members_count')->orderByDesc('id');

        return $this->paginated($query->paginate($this->perPage()), CommunityResource::class);
    }

    /** POST /forum/communities (multipart) */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'        => ['required', 'string', 'min:3', 'max:50', 'regex:/^[\pL\pN _-]+$/u', Rule::unique('communities', 'name')],
            'description' => 'nullable|string|max:1000',
            'rules'       => 'nullable|string|max:5000',
            'icon'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'banner'      => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
        ], [
            'name.regex' => 'Name can only contain letters, numbers, spaces, - and _.',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $user = $request->user();

        $community = DB::transaction(function () use ($request, $user) {
            $community = Community::create([
                'name'          => trim($request->name),
                'slug'          => Community::uniqueSlug($request->name),
                'description'   => $request->description,
                'rules'         => $request->rules,
                'icon'          => $request->hasFile('icon') ? $this->uploadImage($request->file('icon'), 'communities') : null,
                'banner'        => $request->hasFile('banner') ? $this->uploadImage($request->file('banner'), 'communities') : null,
                'created_by'    => $user->id,
                'members_count' => 1,
            ]);

            CommunityMember::create([
                'community_id' => $community->id,
                'user_id'      => $user->id,
                'role'         => Community::ROLE_OWNER,
            ]);

            return $community;
        });

        $community->setAttribute('viewer_role', Community::ROLE_OWNER);

        return response()->json([
            'status'  => true,
            'message' => 'Community created.',
            'data'    => new CommunityResource($community),
        ], 201);
    }

    /** GET /forum/communities/{id|slug} */
    public function show(Request $request, Community $community)
    {
        $community = Community::withViewer($request->user()->id)
            ->with(['creator:id,first_name,last_name,profile_image', 'moderators:id,first_name,last_name,profile_image'])
            ->findOrFail($community->id);

        return response()->json(['status' => true, 'data' => new CommunityResource($community)]);
    }

    /** POST /forum/communities/{id}/update (owner/moderator). Name change nahi hota (Reddit jaisa). */
    public function update(Request $request, Community $community)
    {
        if (!$community->canModerate($request->user()->id)) {
            return $this->forbidden('Only moderators can edit this community.');
        }

        $validator = Validator::make($request->all(), [
            'description'   => 'nullable|string|max:1000',
            'rules'         => 'nullable|string|max:5000',
            'icon'          => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'banner'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'remove_icon'   => 'nullable|boolean',
            'remove_banner' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $data = $request->only(['description', 'rules']);

        foreach (['icon', 'banner'] as $field) {
            if ($request->hasFile($field)) {
                $this->deleteImage($community->$field);
                $data[$field] = $this->uploadImage($request->file($field), 'communities');
            } elseif ($request->boolean('remove_' . $field)) {
                $this->deleteImage($community->$field);
                $data[$field] = null;
            }
        }

        $community->update($data);

        return $this->show($request, $community);
    }

    /** DELETE /forum/communities/{id} (sirf owner) */
    public function destroy(Request $request, Community $community)
    {
        if (!$community->isOwner($request->user()->id)) {
            return $this->forbidden('Only the owner can delete this community.');
        }

        $community->delete();

        return response()->json(['status' => true, 'message' => 'Community deleted.']);
    }

    /** POST /forum/communities/{id}/join */
    public function join(Request $request, Community $community)
    {
        $member = CommunityMember::firstOrCreate(
            ['community_id' => $community->id, 'user_id' => $request->user()->id],
            ['role' => Community::ROLE_MEMBER]
        );

        if ($member->wasRecentlyCreated) {
            $community->increment('members_count');
        }

        return response()->json([
            'status'        => true,
            'message'       => 'Joined community.',
            'is_member'     => true,
            'members_count' => $community->fresh()->members_count,
        ]);
    }

    /** POST /forum/communities/{id}/leave */
    public function leave(Request $request, Community $community)
    {
        $membership = CommunityMember::where('community_id', $community->id)
            ->where('user_id', $request->user()->id);

        if ((clone $membership)->value('role') === Community::ROLE_OWNER) {
            return $this->error('Owner cannot leave the community. Delete it instead.', 422);
        }

        // delete() rows ka count deta hai: double-tap par count do baar kam nahi hoga
        if ($membership->delete() > 0) {
            $community->where('members_count', '>', 0)->whereKey($community->id)->decrement('members_count');
        }

        return response()->json([
            'status'        => true,
            'message'       => 'Left community.',
            'is_member'     => false,
            'members_count' => $community->fresh()->members_count,
        ]);
    }

    /** GET /forum/communities/{id}/members?role=moderator */
    public function members(Request $request, Community $community)
    {
        $members = $community->members()
            ->select('users.id', 'users.first_name', 'users.last_name', 'users.profile_image')
            // when() ke andar relation nahi, query builder milta hai: wherePivotIn wahan nahi chalta
            // (pehle "Unknown column 'pivot_in'" 500 aata tha), is liye pivot column seedha
            ->when($request->query('role') === 'moderator', fn ($q) => $q
                ->whereIn('community_members.role', [Community::ROLE_OWNER, Community::ROLE_MODERATOR]))
            ->orderByRaw("CASE community_members.role WHEN 'owner' THEN 0 WHEN 'moderator' THEN 1 ELSE 2 END")
            ->orderBy('community_members.created_at')
            ->paginate($this->perPage());

        $members->setCollection($members->getCollection()->map(fn ($u) => [
            ...ForumUserResource::orDeleted($u),
            'role'      => $u->pivot->role,
            'joined_at' => $u->pivot->created_at,
        ]));

        return response()->json([
            'status'     => true,
            'data'       => $members->items(),
            'pagination' => [
                'current_page' => $members->currentPage(),
                'last_page'    => $members->lastPage(),
                'per_page'     => $members->perPage(),
                'total'        => $members->total(),
            ],
        ]);
    }

    /** POST /forum/communities/{id}/moderators {user_id} (sirf owner) */
    public function addModerator(Request $request, Community $community)
    {
        if (!$community->isOwner($request->user()->id)) {
            return $this->forbidden('Only the owner can add moderators.');
        }

        $validator = Validator::make($request->all(), ['user_id' => 'required|integer|exists:users,id']);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $member = CommunityMember::where('community_id', $community->id)
            ->where('user_id', $request->user_id)
            ->first();

        if (!$member) {
            return $this->error('User must join the community first.', 422);
        }

        if ($member->role === Community::ROLE_MEMBER) {
            $member->update(['role' => Community::ROLE_MODERATOR]);
        }

        return response()->json(['status' => true, 'message' => 'Moderator added.']);
    }

    /** DELETE /forum/communities/{id}/moderators/{user} (sirf owner) */
    public function removeModerator(Request $request, Community $community, User $user)
    {
        if (!$community->isOwner($request->user()->id)) {
            return $this->forbidden('Only the owner can remove moderators.');
        }

        CommunityMember::where('community_id', $community->id)
            ->where('user_id', $user->id)
            ->where('role', Community::ROLE_MODERATOR)
            ->update(['role' => Community::ROLE_MEMBER]);

        return response()->json(['status' => true, 'message' => 'Moderator removed.']);
    }
}
