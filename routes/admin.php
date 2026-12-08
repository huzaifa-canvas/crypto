<?php

/*
| Admin panel ke naye modules. web.php isse ['auth', 'admin'] middleware,
| /admin prefix aur "admin." route-name prefix ke saath load karta hai.
*/

// Consultants, specializations, consultation bookings
require __DIR__ . '/admin/consultations.php';

// Referrals, forum moderation, settings, pages
require __DIR__ . '/admin/general.php';

// Lesson quizzes + quiz results
require __DIR__ . '/admin/quizzes.php';
