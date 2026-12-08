<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Attempt mein ek sawal ka jawab. Sawal aur options ki copy (admin baad mein badle to bhi history sahi). */
class QuizAttemptAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['attempt_id', 'question_id', 'question_type', 'question', 'selected_options', 'correct_options', 'is_correct'];

    protected $casts = [
        'selected_options' => 'array',
        'correct_options' => 'array',
        'is_correct' => 'boolean',
    ];

    public function attempt() { return $this->belongsTo(QuizAttempt::class, 'attempt_id'); }
}
