<?php

namespace App\Services;

use App\Http\Resources\Forum\ForumUserResource;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Support\Collection;

/**
 * Reddit jaisa nested comment tree banata hai.
 *
 * - Post ke saare comments ek hi query mein aate hain, tree PHP mein banta hai.
 * - Nesting unlimited hai. Response mein `depth` levels tak replies aate hain. Us se
 *   gehre replies ke liye `has_more_replies = true` aata hai aur app
 *   GET /forum/comments/{id}/replies ("Continue this thread") call karti hai.
 * - Delete hua comment jiske replies hain "[deleted]" ban kar dikhta hai, taake thread na toote.
 */
class CommentTreeBuilder
{
    public const SORTS = ['best', 'top', 'new', 'old'];

    /** @var array<int|string, Comment[]> parent_id => children */
    private array $children = [];

    /** @var array<int, bool> comment_id => dikhana hai ya nahi */
    private array $visible = [];

    private string $sort = 'best';

    private ?int $viewerId = null;

    public function __construct(Post $post, ?int $viewerId, string $sort = 'best')
    {
        $this->sort = in_array($sort, self::SORTS, true) ? $sort : 'best';
        $this->viewerId = $viewerId;

        $comments = Comment::withTrashed()
            ->where('post_id', $post->id)
            ->withUserVote($viewerId)
            ->with('user:id,first_name,last_name,profile_image')
            ->get();

        $this->index($comments);
    }

    /**
     * Top-level comments (paginated) + unke replies.
     */
    public function topLevel(int $page, int $perPage, int $maxDepth): array
    {
        $roots = $this->visibleChildren(0);
        $total = count($roots);
        $slice = array_slice($roots, ($page - 1) * $perPage, $perPage);

        return [
            'data'       => array_map(fn ($c) => $this->node($c, 0, $maxDepth), $slice),
            'pagination' => [
                'current_page' => $page,
                'last_page'    => max(1, (int) ceil($total / $perPage)),
                'per_page'     => $perPage,
                'total'        => $total,
            ],
        ];
    }

    /**
     * Ek comment aur uske neeche ka poora thread ("Continue this thread").
     */
    public function subtree(Comment $comment, int $maxDepth): ?array
    {
        $root = $this->find($comment->id);

        return $root && ($this->visible[$root->id] ?? false)
            ? $this->node($root, 0, $maxDepth)
            : null;
    }

    private function index(Collection $comments): void
    {
        foreach ($comments as $comment) {
            $this->children[$comment->parent_id ?? 0][] = $comment;
        }

        // Bottom-up: deleted comment tabhi dikhega jab uske neeche koi zinda reply ho
        foreach ($comments->sortByDesc('depth') as $comment) {
            $isVisible = !$comment->trashed() || ($this->visible[$comment->id] ?? false);
            $this->visible[$comment->id] = $isVisible;

            if ($isVisible && $comment->parent_id) {
                $this->visible[$comment->parent_id] = true;
            }
        }
    }

    private function find(int $id): ?Comment
    {
        foreach ($this->children as $list) {
            foreach ($list as $c) {
                if ($c->id === $id) {
                    return $c;
                }
            }
        }

        return null;
    }

    /** @return Comment[] */
    private function visibleChildren(int $parentId): array
    {
        $list = array_values(array_filter(
            $this->children[$parentId] ?? [],
            fn (Comment $c) => $this->visible[$c->id] ?? false
        ));

        usort($list, fn (Comment $a, Comment $b) => match ($this->sort) {
            'top'   => [$b->score, $b->id] <=> [$a->score, $a->id],
            'new'   => [$b->created_at, $b->id] <=> [$a->created_at, $a->id],
            'old'   => [$a->created_at, $a->id] <=> [$b->created_at, $b->id],
            default => [self::wilson($b), $b->score, $b->id] <=> [self::wilson($a), $a->score, $a->id],
        });

        return $list;
    }

    private function node(Comment $c, int $level, int $maxDepth): array
    {
        $deleted = $c->trashed();
        $kids = $this->visibleChildren($c->id);
        $showReplies = $level < $maxDepth;

        return [
            'id'               => $c->id,
            'post_id'          => $c->post_id,
            'parent_id'        => $c->parent_id,
            'depth'            => $c->depth,
            'body'             => $deleted ? '[deleted]' : $c->body,
            'is_deleted'       => $deleted,
            'score'            => $c->score,
            'user_vote'        => (int) ($c->user_vote ?? 0),
            'is_owner'         => !$deleted && $this->viewerId !== null && (int) $c->user_id === $this->viewerId,
            'is_edited'        => $c->edited_at !== null,
            'author'           => $deleted ? null : ForumUserResource::orDeleted($c->user),
            'created_at'       => $c->created_at,
            'edited_at'        => $c->edited_at,
            'replies_count'    => count($kids),
            'has_more_replies' => !$showReplies && count($kids) > 0,
            'replies'          => $showReplies
                ? array_map(fn ($k) => $this->node($k, $level + 1, $maxDepth), $kids)
                : [],
        ];
    }

    /**
     * Reddit ka "best" sort: Wilson score lower bound. Kam votes wale comment ko
     * sirf 1-2 upvotes ki wajah se upar nahi aane deta.
     */
    private static function wilson(Comment $c): float
    {
        $n = $c->upvotes + $c->downvotes;
        if ($n === 0) {
            return 0.0;
        }

        $z = 1.281551565545; // 80% confidence
        $p = $c->upvotes / $n;

        return ($p + $z * $z / (2 * $n) - $z * sqrt(($p * (1 - $p) + $z * $z / (4 * $n)) / $n))
            / (1 + $z * $z / $n);
    }
}
