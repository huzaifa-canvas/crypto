<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lesson (course_modules) ke aakhir ka quiz. Bina sawal ke quiz = quiz nahi (lesson sirf content se complete). */
class LessonQuiz extends Model
{
    protected $fillable = ['course_id', 'module_id', 'pass_percentage'];

    protected $casts = ['pass_percentage' => 'integer'];

    public function course() { return $this->belongsTo(Course::class); }
    public function module() { return $this->belongsTo(CourseModule::class); }
    public function questions() { return $this->hasMany(QuizQuestion::class, 'quiz_id')->orderBy('sort_order')->orderBy('id'); }
    public function attempts() { return $this->hasMany(QuizAttempt::class, 'quiz_id'); }
}
