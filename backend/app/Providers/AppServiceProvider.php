<?php

namespace App\Providers;

use App\Models\central\JetonAcces;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        // Les jetons Sanctum restent dans la base CENTRALE, meme apres bascule sur la base d'un hotel.
        Sanctum::usePersonalAccessTokenModel(JetonAcces::class);
    }
}
