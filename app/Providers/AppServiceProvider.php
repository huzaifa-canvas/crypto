<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // votes / reports tables mein "post" aur "comment" store hoga (poora class name nahi)
        Relation::morphMap([
            'post'    => \App\Models\Post::class,
            'comment' => \App\Models\Comment::class,
        ]);
    }
}
