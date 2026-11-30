<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Resources\Forum\PostResource;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PostController extends ForumController
{
    private const RELATIONS = [
        'user:id,first_name,last_name,profile_image',
        'community:id,name,slug,icon',
    ];

    /**
     * GET /forum/feed?sort=hot|new|top&t=day|week|month|year|all&type=home|all
     *
     * home = joined communities ki posts. Agar user ne koi community join nahi ki to "all" dikhata hai.
     */
    public function feed(Request $request)
    {
        $user = $request->user();
        $type = $request->query('type', 'home');

        $joinedIds = $user->communities()->pluck('communities.id');
        if ($type === 'home' && $joinedIds->isEmpty()) {
            $type = 'all';
        }

        $query = $this->baseQuery($user->id)
            ->when($type === 'home', fn ($q) => $q->whereIn('posts.community_id', $joinedIds));

        $this->applySort($query, $request);

        return $this->paginated($query->paginate($this->perPage()), PostResource::class, ['feed_type' => $type]);
    }

    /** GET /forum/communities/{id|slug}/posts?sort=hot|new|top&t= (pinned posts sab se upar) */
    public function communityPosts(Request $request, Community $community)
    {
        $query = $this->baseQuery($request->user()->id)
            ->where('posts.community_id', $community->id)
            ->orderByDesc('posts.is_pinned');

        $this->applySort($query, $request);

        return $this->paginated($query->paginate($this->perPage()), PostResource::class);
    }

    /** GET /forum/posts/{id} */
    public function show(Request $request, int $id)
    {
        $post = $this->baseQuery($request->user()->id)->findOrFail($id);

        return response()->json([
            'status'       => true,
            'data'         => new PostResource($post),
            'can_moderate' => $post->community->canModerate($request->user()->id),
        ]);
    }

    /**
     * POST /forum/posts (multipart)
     * type=text: title, body | type=image: title, image, body? | type=link: title, link_url, body?
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'community_id' => ['required', 'integer', Rule::exists('communities', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'type'         => ['required', Rule::in(Post::TYPES)],
            'title'        => 'required|string|max:300',
            'body'         => 'nullable|string|max:40000',
            'image'        => 'required_if:type,image|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'link_url'     => 'required_if:type,link|nullable|url|max:2048',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $user = $request->user();

        $post = DB::transaction(function () use ($request, $user) {
            $post = Post::create([
                'community_id' => $request->community_id,
                'user_id'      => $user->id,
                'type'         => $request->type,
                'title'        => trim($request->title),
                'body'         => $request->body,
                'image'        => $request->type === 'image' ? $this->uploadImage($request->file('image'), 'posts') : null,
                'link_url'     => $request->type === 'link' ? $request->link_url : null,
            ]);

            Community::whereKey($post->community_id)->increment('posts_count');

            return $post;
        });

        // Reddit ki tarah author ka apni post par auto-upvote
        $post->applyVote($user->id, 1);

        return response()->json([
            'status'  => true,
            'message' => 'Post created.',
            'data'    => new PostResource($this->baseQuery($user->id)->findOrFail($post->id)),
        ], 201);
    }

    /** POST /forum/posts/{id}/update: sirf author, sirf body (Reddit mein title edit nahi hota) */
    public function update(Request $request, Post $post)
    {
        if ((int) $post->user_id !== $request->user()->id) {
            return $this->forbidden('You can only edit your own posts.');
        }

        $validator = Validator::make($request->all(), ['body' => 'nullable|string|max:40000']);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $post->update(['body' => $request->body, 'edited_at' => now()]);

        return $this->show($request, $post->id);
    }

    /** DELETE /forum/posts/{id}: author ya community moderator */
    public function destroy(Request $request, Post $post)
    {
        $userId = $request->user()->id;

        if ((int) $post->user_id !== $userId && !$post->community->canModerate($userId)) {
            return $this->forbidden('You can only delete your own posts.');
        }

        DB::transaction(function () use ($post) {
            $post->delete();
            Community::whereKey($post->community_id)->where('posts_count', '>', 0)->decrement('posts_count');
        });

        return response()->json(['status' => true, 'message' => 'Post deleted.']);
    }

    /** POST /forum/posts/{id}/vote {value: 1 | -1 | 0} */
    public function vote(Request $request, Post $post)
    {
        $validator = Validator::make($request->all(), ['value' => ['required', 'integer', Rule::in([1, -1, 0])]]);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $post->applyVote($request->user()->id, (int) $request->value);

        return response()->json([
            'status'    => true,
            'score'     => $post->score,
            'upvotes'   => $post->upvotes,
            'downvotes' => $post->downvotes,
            'user_vote' => (int) $request->value,
        ]);
    }

    /** POST /forum/posts/{id}/save: toggle save/unsave */
    public function toggleSave(Request $request, Post $post)
    {
        $result = $request->user()->savedPosts()->toggle($post->id);
        $saved = in_array($post->id, $result['attached']);

        return response()->json([
            'status'   => true,
            'message'  => $saved ? 'Post saved.' : 'Post unsaved.',
            'is_saved' => $saved,
        ]);
    }

    /** GET /forum/saved-posts */
    public function saved(Request $request)
    {
        $userId = $request->user()->id;

        $query = $this->baseQuery($userId)
            ->join('saved_posts', 'saved_posts.post_id', '=', 'posts.id')
            ->where('saved_posts.user_id', $userId)
            ->orderByDesc('saved_posts.created_at');

        return $this->paginated($query->paginate($this->perPage()), PostResource::class);
    }

    /** GET /forum/my-posts ya GET /forum/users/{id}/posts?sort=new|top */
    public function userPosts(Request $request, ?User $user = null)
    {
        $user ??= $request->user();

        $query = $this->baseQuery($request->user()->id)->where('posts.user_id', $user->id);
        $request->query('sort') === 'top'
            ? $query->orderByDesc('posts.score')->orderByDesc('posts.id')
            : $query->latest('posts.id');

        return $this->paginated($query->paginate($this->perPage()), PostResource::class);
    }

    /** POST /forum/posts/{id}/pin: moderator toggle (community page par sab se upar) */
    public function togglePin(Request $request, Post $post)
    {
        if (!$post->community->canModerate($request->user()->id)) {
            return $this->forbidden('Only moderators can pin posts.');
        }

        $post->timestamps = false;
        $post->update(['is_pinned' => !$post->is_pinned]);

        return response()->json(['status' => true, 'is_pinned' => $post->is_pinned]);
    }

    /** POST /forum/posts/{id}/lock: moderator toggle (locked post par naye comments band) */
    public function toggleLock(Request $request, Post $post)
    {
        if (!$post->community->canModerate($request->user()->id)) {
            return $this->forbidden('Only moderators can lock posts.');
        }

        $post->timestamps = false;
        $post->update(['is_locked' => !$post->is_locked]);

        return response()->json(['status' => true, 'is_locked' => $post->is_locked]);
    }

    /** GET /forum/search?q=&type=posts|communities */
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q'    => 'required|string|min:2|max:100',
            'type' => 'nullable|in:posts,communities',
        ]);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        if ($request->query('type') === 'communities') {
            return app(CommunityController::class)->index($request->merge(['search' => $request->q]));
        }

        $term = '%' . $request->q . '%';
        $query = $this->baseQuery($request->user()->id)
            ->where(fn ($w) => $w->where('posts.title', 'like', $term)->orWhere('posts.body', 'like', $term))
            ->orderByDesc('posts.score')
            ->orderByDesc('posts.id');

        return $this->paginated($query->paginate($this->perPage()), PostResource::class);
    }

    /** Sirf active communities ki posts + viewer ka vote/saved status. */
    private function baseQuery(int $userId): Builder
    {
        return Post::query()
            ->select('posts.*')
            ->withViewer($userId)
            ->with(self::RELATIONS)
            ->whereHas('community', fn ($q) => $q->where('is_active', true));
    }

    private function applySort(Builder $query, Request $request): void
    {
        $sort = $request->query('sort', 'hot');

        if ($sort === 'new') {
            $query->orderByDesc('posts.created_at')->orderByDesc('posts.id');
            return;
        }

        if ($sort === 'top') {
            $since = match ($request->query('t', 'all')) {
                'day'   => now()->subDay(),
                'week'  => now()->subWeek(),
                'month' => now()->subMonth(),
                'year'  => now()->subYear(),
                default => null,
            };

            $query->when($since, fn ($q) => $q->where('posts.created_at', '>=', $since))
                ->orderByDesc('posts.score')
                ->orderByDesc('posts.id');
            return;
        }

        $query->orderByDesc('posts.hot_score')->orderByDesc('posts.id');
    }
}
