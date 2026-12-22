<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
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
        Paginator::defaultView('components.paginasi');

        // Dihitung per tautan karena Wi-Fi kampus memakai satu IP bersama. Batas per IP
        // dibuat longgar, hanya untuk menahan orang yang menebak banyak token.
        RateLimiter::for('kelompok', fn (Request $request) => [
            Limit::perMinute(60)->by('token:'.$request->route()->originalParameter('group')),
            Limit::perMinute(600)->by('ip:'.$request->ip()),
        ]);

        // Turbo memuat ulang penuh jika CSS atau JS berubah setelah pembaruan.
        Vite::useScriptTagAttributes(['data-turbo-track' => 'reload']);
        Vite::useStyleTagAttributes(['data-turbo-track' => 'reload']);
    }
}
