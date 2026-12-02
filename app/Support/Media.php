<?php

namespace App\Support;

/**
 * DB mein file paths do tarah ke hain:
 *  - "uploads/..."  → public/ folder mein (purana data, API uploads)
 *  - "courses/...", "course_content/..." → public/storage (public disk; admin panel uploads) → URL "storage/..."
 * Ye helper dono ka poora URL deta hai.
 */
class Media
{
    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');

        return str_starts_with($path, 'uploads/') || str_starts_with($path, 'storage/')
            ? asset($path)
            : asset('storage/' . $path);
    }
}
