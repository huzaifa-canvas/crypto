<?php

namespace App\Models;

use App\Models\Concerns\Votable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use SoftDeletes, Votable;

    protected $fillable = [
        'post_id', 'user_id', 'parent_id', 'depth', 'body',
        'score', 'upvotes', 'downvotes', 'edited_at',
    ];

    protected $casts = [
        'depth'     => 'integer',
        'score'     => 'integer',
        'upvotes'   => 'integer',
        'downvotes' => 'integer',
        'edited_at' => 'datetime',
    ];

    /** Route binding: deleted post / inactive community ka comment 404 dega. */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? $this->getRouteKeyName(), $value)
            ->whereHas('post.community', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }
}
