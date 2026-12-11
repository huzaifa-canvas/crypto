<?php

return [
    /*
     * Admin panel mein lesson quiz (Add / Manage quiz, Quiz Results). Filhal band.
     * Wapas chalu: .env mein QUIZ_ADMIN_ENABLED=true, phir `php artisan config:clear`.
     * Mobile API par asar nahi: jis lesson mein quiz nahi, woh content se complete hota hai.
     */
    'admin_enabled' => (bool) env('QUIZ_ADMIN_ENABLED', false),

    /* quizzes:backup ki CSV files yahan (har backup apne date-time folder mein) */
    'backup_path' => storage_path('app/quiz-backups'),
];
