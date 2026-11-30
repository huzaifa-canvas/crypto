<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Community;
use App\Models\Post;
use App\Models\Report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ForumModerationController extends Controller
{
    // ---------------- Communities ----------------

    /** GET /admin/forum/communities?search=&status=active|inactive */
    public function communities(Request $request)
    {
        $communities = Community::query()
            ->with('creator:id,first_name,last_name,email')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('members_count')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all'      => Community::count(),
            'active'   => Community::where('is_active', true)->count(),
            'inactive' => Community::where('is_active', false)->count(),
            'pending_reports' => $this->reportedItemsCount('pending'),
        ];

        return view('admin.forum.communities', compact('communities', 'counts'));
    }

    /** POST /admin/forum/communities/{community}/toggle: active ↔ inactive (inactive = app mein chhup jati hai) */
    public function toggleCommunity(int $id)
    {
        $community = Community::findOrFail($id);
        $community->update(['is_active' => !$community->is_active]);

        return back()->with('success', "Community \"{$community->name}\" is now " . ($community->is_active ? 'active' : 'inactive') . '.');
    }

    /** DELETE /admin/forum/communities/{community} (soft delete) */
    public function destroyCommunity(int $id)
    {
        $community = Community::findOrFail($id);
        $community->delete();

        return back()->with('success', "Community \"{$community->name}\" deleted.");
    }

    // ---------------- Posts ----------------

    /** GET /admin/forum/posts?search=&community= */
    public function posts(Request $request)
    {
        $posts = Post::query()
            ->with(['user:id,first_name,last_name,email', 'community' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug')])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('body', 'like', $term));
            })
            ->when($request->filled('community'), fn ($q) => $q->where('community_id', $request->query('community')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $communities = Community::orderBy('name')->get(['id', 'name']);

        return view('admin.forum.posts', compact('posts', 'communities'));
    }

    /** POST /admin/forum/posts/{post}/pin | /lock */
    public function togglePostFlag(int $id, string $flag)
    {
        abort_unless(in_array($flag, ['pin', 'lock'], true), 404);

        $post = Post::findOrFail($id);
        $column = $flag === 'pin' ? 'is_pinned' : 'is_locked';
        $post->timestamps = false;
        $post->update([$column => !$post->$column]);

        return back()->with('success', 'Post ' . ($post->$column ? ($flag === 'pin' ? 'pinned' : 'locked') : ($flag === 'pin' ? 'unpinned' : 'unlocked')) . '.');
    }

    /** DELETE /admin/forum/posts/{post} */
    public function destroyPost(int $id)
    {
        $post = Post::findOrFail($id);
        $this->removeContent($post);

        return back()->with('success', 'Post removed.');
    }

    // ---------------- Reports ----------------

    /** GET /admin/forum/reports?status=pending|resolved|dismissed&type=post|comment */
    public function reports(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'resolved', 'dismissed'], true)
            ? $request->query('status')
            : 'pending';

        // Ek item ki saari reports ek row mein
        $groups = Report::query()
            ->select('reportable_type', 'reportable_id')
            ->selectRaw('COUNT(*) as reports_count, MAX(created_at) as last_reported_at')
            ->where('status', $status)
            ->when(in_array($request->query('type'), ['post', 'comment'], true), fn ($q) => $q->where('reportable_type', $request->query('type')))
            ->groupBy('reportable_type', 'reportable_id')
            ->orderByDesc('reports_count')
            ->orderByDesc('last_reported_at')
            ->paginate(15)
            ->withQueryString();

        // Items + reasons ek saath load karo (N+1 se bachne ke liye)
        $postIds = $groups->getCollection()->where('reportable_type', 'post')->pluck('reportable_id');
        $commentIds = $groups->getCollection()->where('reportable_type', 'comment')->pluck('reportable_id');

        $posts = Post::withTrashed()
            ->with(['user:id,first_name,last_name,email', 'community' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug')])
            ->whereIn('id', $postIds)->get()->keyBy('id');

        $comments = Comment::withTrashed()
            ->with(['user:id,first_name,last_name,email', 'post' => fn ($q) => $q->withTrashed()->select('id', 'title', 'community_id'),
                'post.community' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug')])
            ->whereIn('id', $commentIds)->get()->keyBy('id');

        $reasons = Report::query()
            ->where('status', $status)
            ->where(function ($q) use ($postIds, $commentIds) {
                $q->where(fn ($p) => $p->where('reportable_type', 'post')->whereIn('reportable_id', $postIds))
                    ->orWhere(fn ($c) => $c->where('reportable_type', 'comment')->whereIn('reportable_id', $commentIds));
            })
            ->with('reporter:id,first_name,last_name,email')
            ->latest('id')
            ->get()
            ->groupBy(fn ($r) => $r->reportable_type . '-' . $r->reportable_id);

        $groups->getCollection()->transform(function ($g) use ($posts, $comments, $reasons) {
            $g->item = $g->reportable_type === 'post' ? $posts->get($g->reportable_id) : $comments->get($g->reportable_id);
            $g->reports = $reasons->get($g->reportable_type . '-' . $g->reportable_id, collect());
            return $g;
        });

        $counts = collect(['pending', 'resolved', 'dismissed'])->mapWithKeys(fn ($s) => [$s => $this->reportedItemsCount($s)]);

        return view('admin.forum.reports', compact('groups', 'status', 'counts'));
    }

    /** POST /admin/forum/reports/action {type: post|comment, id, action: dismiss|remove} */
    public function reportAction(Request $request)
    {
        $data = $request->validate([
            'type'   => ['required', Rule::in(['post', 'comment'])],
            'id'     => 'required|integer',
            'action' => ['required', Rule::in(['dismiss', 'remove'])],
        ]);

        $reports = Report::where('reportable_type', $data['type'])
            ->where('reportable_id', $data['id'])
            ->where('status', 'pending');

        if ($data['action'] === 'dismiss') {
            $reports->update(['status' => 'dismissed']);

            return back()->with('success', 'Reports dismissed. The content stays visible.');
        }

        $model = $data['type'] === 'post' ? Post::withTrashed()->find($data['id']) : Comment::withTrashed()->find($data['id']);

        DB::transaction(function () use ($model, $reports) {
            if ($model && !$model->trashed()) {
                $this->removeContent($model);
            }
            $reports->update(['status' => 'resolved']);
        });

        return back()->with('success', ucfirst($data['type']) . ' removed and reports resolved.');
    }

    /** Kitne alag posts/comments ki is status ki reports hain. */
    private function reportedItemsCount(string $status): int
    {
        return DB::query()->fromSub(
            Report::select('reportable_type', 'reportable_id')->where('status', $status)->distinct(),
            'reported_items'
        )->count();
    }

    /**
     * Post / comment soft delete + counters theek karo (API ke PostController / CommentController jaisa).
     * Post ki saari pending reports bhi resolve ho jati hain.
     */
    private function removeContent(Model $model): void
    {
        DB::transaction(function () use ($model) {
            if ($model instanceof Post) {
                $model->delete();
                Community::whereKey($model->community_id)->where('posts_count', '>', 0)->decrement('posts_count');
                Report::where('reportable_type', 'post')->where('reportable_id', $model->id)
                    ->where('status', 'pending')->update(['status' => 'resolved']);
                return;
            }

            /** @var Comment $model */
            $model->delete();
            Post::withTrashed()->whereKey($model->post_id)->where('comments_count', '>', 0)
                ->toBase()->decrement('comments_count');
            Report::where('reportable_type', 'comment')->where('reportable_id', $model->id)
                ->where('status', 'pending')->update(['status' => 'resolved']);
        });
    }
}
