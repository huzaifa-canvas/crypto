<?php

namespace App\Models\Concerns;

use App\Models\Vote;
use Illuminate\Support\Facades\DB;

/**
 * Upvote / downvote logic jo Post aur Comment dono share karte hain.
 * Model par `upvotes`, `downvotes`, `score` columns hone chahiye.
 */
trait Votable
{
    public function votes()
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    /**
     * Scope: har row ke saath current user ka vote (1, -1 ya null) as `user_vote`.
     */
    public function scopeWithUserVote($query, ?int $userId)
    {
        if (!$userId) {
            return $query;
        }

        if (is_null($query->getQuery()->columns)) {
            $query->select($this->getTable() . '.*');
        }

        return $query->addSelect(['user_vote' => Vote::select('value')
            ->whereColumn('votes.votable_id', $this->getTable() . '.id')
            ->where('votes.votable_type', $this->getMorphClass())
            ->where('votes.user_id', $userId)
            ->limit(1),
        ]);
    }

    /**
     * Vote lagao / badlo / hatao. $value: 1 = upvote, -1 = downvote, 0 = vote remove.
     */
    public function applyVote(int $userId, int $value): void
    {
        DB::transaction(function () use ($userId, $value) {
            /** @var static $model */
            $model = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            $existing = Vote::where('user_id', $userId)
                ->where('votable_type', $this->getMorphClass())
                ->where('votable_id', $this->getKey())
                ->lockForUpdate()
                ->first();

            $old = $existing ? (int) $existing->value : 0;
            if ($old === $value) {
                return;
            }

            if ($value === 0) {
                $existing->delete();
            } elseif ($existing) {
                $existing->update(['value' => $value]);
            } else {
                Vote::create([
                    'user_id'      => $userId,
                    'votable_type' => $this->getMorphClass(),
                    'votable_id'   => $this->getKey(),
                    'value'        => $value,
                ]);
            }

            $model->upvotes   += (int) ($value === 1) - (int) ($old === 1);
            $model->downvotes += (int) ($value === -1) - (int) ($old === -1);
            $model->score      = $model->upvotes - $model->downvotes;
            $model->onScoreChanged();

            // Vote se updated_at change nahi hona chahiye
            $model->timestamps = false;
            $model->save();

            $this->forceFill($model->only(['upvotes', 'downvotes', 'score', 'hot_score']));
        });

        $this->setAttribute('user_vote', $value === 0 ? null : $value);
    }

    /** Post isko override karke hot_score recalculate karta hai. */
    protected function onScoreChanged(): void
    {
    }
}
