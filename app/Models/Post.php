<?php

namespace App\Models;

use App\Models\Concerns\Votable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Post extends Model
{
    use SoftDeletes, Votable;

    public const TYPES = ['text', 'image', 'link'];

    protected $fillable = [
        'community_id', 'user_id', 'title', 'body', 'type', 'image', 'link_url',
        'score', 'upvotes', 'downvotes', 'comments_count', 'hot_score',
        'is_pinned', 'is_locked', 'edited_at',
    ];

    protected $casts = [
        'is_pinned'      => 'boolean',
        'is_locked'      => 'boolean',
        'score'          => 'integer',
        'upvotes'        => 'integer',
        'downvotes'      => 'integer',
        'comments_count' => 'integer',
        'hot_score'      => 'float',
        'edited_at'      => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Post $post) {
            $post->hot_score = static::hotScore((int) $post->score, $post->created_at ?? now());
        });
    }

    /** Route binding: deleted / inactive community ki post 404 degi. */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('community', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();
    }

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function savedBy()
    {
        return $this->belongsToMany(User::class, 'saved_posts')->withTimestamps();
    }

    /**
     * Scope: user_vote aur is_saved fields, taake app mein buttons ka state sahi dikhe.
     */
    public function scopeWithViewer($query, ?int $userId)
    {
        if (!$userId) {
            return $query;
        }

        return $query->withUserVote($userId)
            ->withExists(['savedBy as is_saved' => fn ($q) => $q->where('users.id', $userId)]);
    }

    /**
     * Reddit ka "hot" ranking formula: zyada score aur nayi post = upar.
     * Har 12.5 ghante purani post ko 10x zyada votes chahiye upar rehne ke liye.
     */
    public static function hotScore(int $score, Carbon $createdAt): float
    {
        $order = log10(max(abs($score), 1));
        $sign = $score <=> 0;
        $seconds = $createdAt->getTimestamp() - 1134028003;

        return round($sign * $order + $seconds / 45000, 7);
    }

    protected function onScoreChanged(): void
    {
        $this->hot_score = static::hotScore($this->score, $this->created_at);
    }
}
