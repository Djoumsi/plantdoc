<?php

namespace App\Providers;

use App\Models\Utilisateur;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Toute écriture (POST/PUT/DELETE) : 30 par minute et par adresse IP, avec ou sans compte.
        RateLimiter::for('ecritures', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(30)->by($request->ip()));

        // $moi (compte ou visiteur) et le compteur de notifications pour toutes les vues.
        View::composer('*', function ($view) {
            $moi = auth()->user();
            $moi = $moi instanceof Utilisateur ? $moi : null;
            $partage = [
                'moi' => $moi,
                'nbNotifs' => $moi ? once(fn () => $moi->notificationsNonLues()) : 0,
            ];
            foreach ($partage as $cle => $valeur) {
                if (! array_key_exists($cle, $view->getData())) {
                    $view->with($cle, $valeur);
                }
            }
        });
    }
}
