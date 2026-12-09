<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    public const SINGLE = 'single';           // sirf 1 sahi option
    public const MULTIPLE = 'multiple';       // 1 ya zyada sahi options
    public const TRUE_FALSE = 'true_false';   // 2 fixed options: True / False

    public const TYPES = [
        self::SINGLE => 'Single correct',
        self::MULTIPLE => 'Multiple correct',
        self::TRUE_FALSE => 'True / False',
    ];

    protected $fillable = ['quiz_id', 'type', 'question', 'explanation', 'sort_order'];

    public function quiz() { return $this->belongsTo(LessonQuiz::class, 'quiz_id'); }
    public function options() { return $this->hasMany(QuizOption::class, 'question_id')->orderBy('sort_order')->orderBy('id'); }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
