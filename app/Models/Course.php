<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $casts = ['is_free' => 'boolean'];

    protected $fillable = [
        'category_id','name','slug','author','price','description',
        'featured','status','is_free','feature_image','rating',
        'what_you_learn','preview_video'
    ];

    public function category(){ return $this->belongsTo(CourseCategorie::class); }
    public function sessions(){ return $this->hasMany(CourseSession::class); }
    public function modules() { return $this->hasMany(CourseModule::class)->orderBy('sort_order'); }
    public function ratings(){ return $this->hasMany(CourseRating::class); }
    public function bookings(){ return $this->hasMany(CourseBooking::class); }

    protected static function booted(): void
    {
        // Course delete: modules + sessions + unki files. (DB cascade rows hata deta hai lekin files nahi)
        static::deleting(function (Course $course) {
            $course->modules()->get()->each->delete();
            $course->sessions()->get()->each->delete();
        });
    }
}
