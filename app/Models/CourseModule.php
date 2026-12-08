<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseModule extends Model
{
    use HasFactory;

    protected $fillable = ['course_id', 'title', 'sort_order'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** Lesson ke aakhir ka quiz */
    public function quiz()
    {
        return $this->hasOne(LessonQuiz::class, 'module_id');
    }

    public function sessions()
    {
        return $this->hasMany(CourseSession::class, 'module_id')->orderBy('id');
    }

    protected static function booted(): void
    {
        // Module ke saath uske sessions (aur unki files) bhi delete; bina module ke session nahi bachte
        static::deleting(fn (CourseModule $module) => $module->sessions()->get()->each->delete());
    }
}
