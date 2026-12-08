<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Learner ka ek quiz attempt (har retake alag row). */
class QuizAttempt extends Model
{
    protected $fillable = ['quiz_id', 'user_id', 'course_id', 'module_id', 'correct_count', 'total_questions', 'score', 'pass_percentage', 'passed'];

    protected $casts = [
        'passed' => 'boolean',
        'correct_count' => 'integer',
        'total_questions' => 'integer',
        'score' => 'integer',
        'pass_percentage' => 'integer',
    ];

    public function quiz() { return $this->belongsTo(LessonQuiz::class, 'quiz_id'); }
    public function user() { return $this->belongsTo(User::class); }
    public function course() { return $this->belongsTo(Course::class); }
    public function module() { return $this->belongsTo(CourseModule::class); }
    public function answers() { return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id')->orderBy('id'); }

    /** Mobile app ke liye */
    public function toApiArray(?int $number = null, bool $withAnswers = false): array
    {
        $data = [
            'id' => $this->id,
            'attempt_number' => $number,
            'lesson_id' => $this->module_id,
            'quiz_id' => $this->quiz_id,
            'score' => $this->score,
            'correct_count' => $this->correct_count,
            'total_questions' => $this->total_questions,
            'pass_percentage' => $this->pass_percentage,
            'passed' => $this->passed,
            'submitted_at' => $this->created_at?->toIso8601String(),
        ];

        if ($withAnswers) {
            $data['answers'] = $this->answers->map(fn (QuizAttemptAnswer $a) => [
                'question_id' => $a->question_id,
                'is_correct' => $a->is_correct,
                'selected_option_ids' => array_column($a->selected_options, 'id'),
                'correct_option_ids' => array_column($a->correct_options, 'id'),
            ])->values()->all();
        }

        return $data;
    }
}
