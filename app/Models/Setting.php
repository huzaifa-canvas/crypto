<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'app_settings';

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());

        return $all[$key] ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** Kisi ke code se signup hone par referrer ke wallet mein itne $ */
    public static function referralSignupReward(): float
    {
        return (float) static::get('referral_signup_reward', 5);
    }

    public static function consultationCancelHours(): int
    {
        return (int) static::get('consultation_cancel_hours', 24);
    }
}
