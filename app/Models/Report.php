<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    public const REASONS = ['spam', 'harassment', 'hate', 'misinformation', 'scam', 'nsfw', 'other'];

    protected $fillable = ['reporter_id', 'reportable_type', 'reportable_id', 'reason', 'details', 'status'];

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportable()
    {
        return $this->morphTo()->withTrashed();
    }
}
