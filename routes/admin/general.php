<?php

use App\Http\Controllers\Admin\ForumModerationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ReferralController;
use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

// Referrals / forum moderation / settings / pages admin routes
// (admin.php ke andar: ['auth','admin'], /admin prefix, "admin." name prefix)

// Referrals
Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
Route::post('/referrals/adjust', [ReferralController::class, 'adjust'])->name('referrals.adjust');

// Forum moderation
Route::prefix('forum')->name('forum.')->group(function () {
    Route::get('/communities', [ForumModerationController::class, 'communities'])->name('communities.index');
    Route::post('/communities/{id}/toggle', [ForumModerationController::class, 'toggleCommunity'])->whereNumber('id')->name('communities.toggle');
    Route::delete('/communities/{id}', [ForumModerationController::class, 'destroyCommunity'])->whereNumber('id')->name('communities.destroy');

    Route::get('/posts', [ForumModerationController::class, 'posts'])->name('posts.index');
    Route::post('/posts/{id}/{flag}', [ForumModerationController::class, 'togglePostFlag'])->whereNumber('id')->whereIn('flag', ['pin', 'lock'])->name('posts.toggle');
    Route::delete('/posts/{id}', [ForumModerationController::class, 'destroyPost'])->whereNumber('id')->name('posts.destroy');

    Route::get('/reports', [ForumModerationController::class, 'reports'])->name('reports.index');
    Route::post('/reports/action', [ForumModerationController::class, 'reportAction'])->name('reports.action');
});

// Settings
Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

// Pages (privacy policy, terms, help)
Route::get('/pages', [PageController::class, 'index'])->name('pages.index');
Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
Route::put('/pages/{page}', [PageController::class, 'update'])->name('pages.update');

// RevenueCat in-app purchases ledger
Route::get('purchases', [\App\Http\Controllers\Admin\StorePurchaseController::class, 'index'])->name('purchases.index');
