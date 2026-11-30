<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Community extends Model
{
    use SoftDeletes;

    public const ROLE_OWNER = 'owner';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_MEMBER = 'member';

    protected $fillable = [
        'name', 'slug', 'description', 'rules', 'icon', 'banner',
        'created_by', 'members_count', 'posts_count', 'is_active',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'members_count' => 'integer',
        'posts_count'   => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'community_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function moderators()
    {
        return $this->members()->wherePivotIn('role', [self::ROLE_OWNER, self::ROLE_MODERATOR]);
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: current user ka membership status (`viewer_role` = owner/moderator/member/null).
     */
    public function scopeWithViewer($query, ?int $userId)
    {
        if (!$userId) {
            return $query;
        }

        if (is_null($query->getQuery()->columns)) {
            $query->select('communities.*');
        }

        return $query->addSelect(['viewer_role' => CommunityMember::select('role')
            ->whereColumn('community_members.community_id', 'communities.id')
            ->where('community_members.user_id', $userId)
            ->limit(1),
        ]);
    }

    /** Route binding: /communities/5 ya /communities/bitcoin-traders dono chalenge. */
    public function resolveRouteBinding($value, $field = null)
    {
        $query = $this->newQuery()->active();

        if ($field) {
            return $query->where($field, $value)->firstOrFail();
        }

        return ctype_digit((string) $value)
            ? $query->whereKey($value)->firstOrFail()
            : $query->where('slug', $value)->firstOrFail();
    }

    public function roleOf(?int $userId): ?string
    {
        if (!$userId) {
            return null;
        }

        return CommunityMember::where('community_id', $this->id)
            ->where('user_id', $userId)
            ->value('role');
    }

    public function isOwner(?int $userId): bool
    {
        return $this->roleOf($userId) === self::ROLE_OWNER;
    }

    public function canModerate(?int $userId): bool
    {
        return in_array($this->roleOf($userId), [self::ROLE_OWNER, self::ROLE_MODERATOR], true);
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'community';
        $slug = $base;
        $i = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
