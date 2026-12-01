<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\URL;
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
        // Live server proxy ke peeche hai: APP_URL https ho to saare links (CSS/JS bhi) https se banao,
        // warna browser mixed-content block kar deta hai aur CSS load nahi hoti
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // votes / reports tables mein "post" aur "comment" store hoga (poora class name nahi)
        Relation::morphMap([
            'post'    => \App\Models\Post::class,
            'comment' => \App\Models\Comment::class,
        ]);
    }
}
