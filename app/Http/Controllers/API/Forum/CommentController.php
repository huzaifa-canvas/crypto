<?php

namespace App\Http\Controllers\API\Forum;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ForumReplyNotification;
use App\Services\CommentTreeBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CommentController extends ForumController
{
    /**
     * GET /forum/posts/{id}/comments?sort=best|top|new|old&page=1&per_page=20&depth=6
     * Top-level comments paginated, har ek ke andar nested replies.
     */
    public function index(Request $request, Post $post)
    {
        $tree = new CommentTreeBuilder($post, $request->user()->id, (string) $request->query('sort', 'best'));
        $result = $tree->topLevel(max(1, (int) $request->query('page', 1)), $this->perPage(), $this->depth($request));

        return response()->json(['status' => true, ...$result]);
    }

    /**
     * GET /forum/comments/{id}/replies?sort=&depth=6
     * "Continue this thread": ek comment aur uske neeche ka thread.
     */
    public function replies(Request $request, int $id)
    {
        $comment = Comment::withTrashed()->findOrFail($id);
        $post = Post::findOrFail($comment->post_id);

        $tree = new CommentTreeBuilder($post, $request->user()->id, (string) $request->query('sort', 'best'));
        $node = $tree->subtree($comment, $this->depth($request));

        if (!$node) {
            return $this->error('Comment not found.', 404);
        }

        return response()->json(['status' => true, 'data' => $node]);
    }

    /** POST /forum/posts/{id}/comments {body, parent_id?} */
    public function store(Request $request, Post $post)
    {
        if ($post->is_locked) {
            return $this->forbidden('This post is locked. New comments are not allowed.');
        }

        $validator = Validator::make($request->all(), [
            'body'      => 'required|string|max:10000',
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')
                ->where('post_id', $post->id)
                ->whereNull('deleted_at')],
        ], [
            'parent_id.exists' => 'The comment you are replying to no longer exists.',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $user = $request->user();
        $parent = $request->parent_id ? Comment::find($request->parent_id) : null;

        $comment = DB::transaction(function () use ($request, $post, $user, $parent) {
            $comment = Comment::create([
                'post_id'   => $post->id,
                'user_id'   => $user->id,
                'parent_id' => $parent?->id,
                'depth'     => $parent ? $parent->depth + 1 : 0,
                'body'      => $request->body,
            ]);

            $post->timestamps = false;
            $post->increment('comments_count');

            return $comment;
        });

        $comment->applyVote($user->id, 1); // Reddit jaisa auto-upvote

        $this->notifyReply($comment, $post, $parent, $user);

        $comment->load('user:id,first_name,last_name,profile_image');
        $tree = new CommentTreeBuilder($post, $user->id);

        return response()->json([
            'status'  => true,
            'message' => 'Comment added.',
            'data'    => $tree->subtree($comment, 0),
        ], 201);
    }

    /** POST /forum/comments/{id}/update {body}: sirf author */
    public function update(Request $request, Comment $comment)
    {
        if ((int) $comment->user_id !== $request->user()->id) {
            return $this->forbidden('You can only edit your own comments.');
        }

        $validator = Validator::make($request->all(), ['body' => 'required|string|max:10000']);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $comment->update(['body' => $request->body, 'edited_at' => now()]);

        $tree = new CommentTreeBuilder($comment->post, $request->user()->id);

        return response()->json(['status' => true, 'message' => 'Comment updated.', 'data' => $tree->subtree($comment, 0)]);
    }

    /** DELETE /forum/comments/{id}: author ya community moderator. Replies "[deleted]" ke neeche rehte hain. */
    public function destroy(Request $request, Comment $comment)
    {
        $userId = $request->user()->id;
        $post = Post::withTrashed()->with('community')->find($comment->post_id);

        if ((int) $comment->user_id !== $userId && !$post?->community?->canModerate($userId)) {
            return $this->forbidden('You can only delete your own comments.');
        }

        DB::transaction(function () use ($comment, $post) {
            $comment->delete();

            if ($post && $post->comments_count > 0) {
                $post->timestamps = false;
                $post->decrement('comments_count');
            }
        });

        return response()->json(['status' => true, 'message' => 'Comment deleted.']);
    }

    /** POST /forum/comments/{id}/vote {value: 1 | -1 | 0} */
    public function vote(Request $request, Comment $comment)
    {
        $validator = Validator::make($request->all(), ['value' => ['required', 'integer', Rule::in([1, -1, 0])]]);
        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $comment->applyVote($request->user()->id, (int) $request->value);

        return response()->json([
            'status'    => true,
            'score'     => $comment->score,
            'user_vote' => (int) $request->value,
        ]);
    }

    /** GET /forum/my-comments ya GET /forum/users/{id}/comments */
    public function userComments(Request $request, ?User $user = null)
    {
        $user ??= $request->user();

        $comments = Comment::where('user_id', $user->id)
            ->whereHas('post.community', fn ($q) => $q->where('is_active', true))
            ->withUserVote($request->user()->id)
            ->with('post:id,title,community_id', 'post.community:id,name,slug')
            ->latest('id')
            ->paginate($this->perPage());

        return response()->json([
            'status'     => true,
            'data'       => $comments->getCollection()->map(fn (Comment $c) => [
                'id'         => $c->id,
                'body'       => $c->body,
                'score'      => $c->score,
                'user_vote'  => (int) ($c->user_vote ?? 0),
                'parent_id'  => $c->parent_id,
                'post'       => ['id' => $c->post->id, 'title' => $c->post->title],
                'community'  => ['id' => $c->post->community->id, 'name' => $c->post->community->name, 'slug' => $c->post->community->slug],
                'created_at' => $c->created_at,
                'edited_at'  => $c->edited_at,
            ]),
            'pagination' => [
                'current_page' => $comments->currentPage(),
                'last_page'    => $comments->lastPage(),
                'per_page'     => $comments->perPage(),
                'total'        => $comments->total(),
            ],
        ]);
    }

    /** Reply ki notification: parent comment ke author ko, ya top-level ho to post ke author ko. */
    private function notifyReply(Comment $comment, Post $post, ?Comment $parent, User $actor): void
    {
        $recipientId = $parent ? $parent->user_id : $post->user_id;

        if (!$recipientId || (int) $recipientId === $actor->id) {
            return;
        }

        User::find($recipientId)?->notify(new ForumReplyNotification(
            $comment,
            $parent ? ForumReplyNotification::COMMENT_REPLY : ForumReplyNotification::POST_REPLY
        ));
    }

    private function depth(Request $request): int
    {
        return min(max((int) $request->query('depth', 6), 0), 20);
    }
}
