<?php

namespace App\Providers;

use App\Multitienda\ContextoImpersonacion;
use App\Multitienda\ContextoTienda;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una instancia por petición o por job; nunca se arrastra a la siguiente.
        $this->app->scoped(ContextoTienda::class);
        $this->app->scoped(ContextoImpersonacion::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Detecta consultas N+1 y atributos no cargados fuera de producción.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        Paginator::defaultView('partials.paginacion');

        $this->configurarLimitesDeTasa();
    }

    /**
     * Además de estos límites por IP, el servicio de inicio de sesión limita
     * por cuenta (correo + IP) y el desafío de doble factor por usuario.
     */
    private function configurarLimitesDeTasa(): void
    {
        RateLimiter::for('inicio-sesion', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('dos-factores', fn (Request $request) => Limit::perMinute(10)->by($request->session()->getId().'|'.$request->ip()));
        RateLimiter::for('contrasena', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('registro', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
    }
}
