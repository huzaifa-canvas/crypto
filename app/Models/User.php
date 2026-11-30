<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'otp',
        'otp_expires_at',
        'profile_image',
        'headline',
        'referred_by',
        'language',
        'push_notifications',
        'google_id',
        'apple_id',
    ];

    // `role` jaan boojh kar fillable mein nahi: koi API se khud ko admin na bana sake.

    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_expires_at',
        'google_id',
        'apple_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->referral_code ??= static::generateReferralCode();
        });
    }

    public static function generateReferralCode(): string
    {
        do {
            $code = strtoupper(\Illuminate\Support\Str::random(8));
        } while (static::withTrashed()->where('referral_code', $code)->exists());

        return $code;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'push_notifications' => 'boolean',
        'wallet_balance' => 'decimal:2',
    ];

    // ---------------- Referral ----------------

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    // ---------------- Learning / Consultations ----------------

    public function consultationBookings()
    {
        return $this->hasMany(ConsultationBooking::class);
    }

    public function savedCourses()
    {
        return $this->belongsToMany(Course::class, 'saved_courses')->withTimestamps();
    }

    public function viewedCourses()
    {
        return $this->belongsToMany(Course::class, 'course_views')->withPivot('viewed_at');
    }

    /**
     * Full name. The users table has first_name/last_name only, but many views use $user->name.
     */
    public function getNameAttribute(): string
    {
        return trim(($this->attributes['first_name'] ?? '') . ' ' . ($this->attributes['last_name'] ?? '')) ?: ($this->attributes['email'] ?? 'User');
    }

    /** Two-letter initials for avatars. */
    public function getInitialsAttribute(): string
    {
        $first = mb_substr($this->attributes['first_name'] ?? '', 0, 1);
        $last = mb_substr($this->attributes['last_name'] ?? '', 0, 1);

        return mb_strtoupper(($first . $last) ?: mb_substr($this->attributes['email'] ?? 'U', 0, 1));
    }

    public function bookings()
    {
        return $this->hasMany(CourseBooking::class);
    }

    // ---------------- Community Forum ----------------

    public function communities()
    {
        return $this->belongsToMany(Community::class, 'community_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function savedPosts()
    {
        return $this->belongsToMany(Post::class, 'saved_posts')->withTimestamps();
    }

    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }

    /** FcmChannel isse user ke saare device tokens leta hai. */
    public function routeNotificationForFcm(): array
    {
        return $this->deviceTokens()->pluck('token')->all();
    }
}
