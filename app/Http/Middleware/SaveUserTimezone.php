<?php

namespace App\Http\Middleware;

use Closure;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * App har API request par X-Timezone (IANA, e.g. Asia/Karachi) bhejta hai.
 * Sahi naam ho aur badla ho to logged-in user par save, request se pehle,
 * taake isi request mein bana certificate sahi local date le.
 */
class SaveUserTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        $timezone = trim((string) $request->header('X-Timezone'));

        if ($timezone !== '' && self::isValid($timezone)) {
            $user = Auth::guard('sanctum')->user();
            if ($user && $user->timezone !== $timezone) {
                $user->forceFill(['timezone' => $timezone])->saveQuietly();
            }
        }

        return $next($request);
    }

    /** Purane naam (Asia/Calcutta) bhi IANA ke hain aur kuch phones abhi bhi bhejte hain */
    public static function isValid(string $timezone): bool
    {
        return in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);
    }
}
