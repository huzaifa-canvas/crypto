<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CourseSession extends Model
{
    use HasFactory;

    protected $fillable = ['course_id','module_id','title','description','file_path','mime_type','duration_seconds'];
    public function course(){ return $this->belongsTo(Course::class); }
    public function module(){ return $this->belongsTo(CourseModule::class); }
    public function progress(){ return $this->hasOne(CourseProgress::class, 'session_id'); }

    protected static function booted(): void
    {
        // Session delete ho to uski upload ki hui file bhi hatao
        static::deleted(fn (CourseSession $session) => static::deleteFile($session->file_path));
    }

    /** Sirf admin ki upload (public disk, course_content/) delete hoti hai; seeder ki shared files nahi. */
    public static function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'course_content/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
