<?php

namespace App\Providers;

use App\Multitienda\ContextoImpersonacion;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\EstrategiaResolucion;
use App\Multitienda\Resolucion\PorDominioPropio;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Multitienda\Resolucion\PorSubdominio;
use App\Servicios\Catalogo\Imagenes\AlmacenCloudinary;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenSimulado;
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

        // Cambiar de estrategia es cambiar plataforma.resolucion_tienda, no las rutas.
        $this->app->bind(EstrategiaResolucion::class, fn () => match (config('plataforma.resolucion_tienda')) {
            'subdominio' => new PorSubdominio,
            'dominio' => new PorDominioPropio,
            default => new PorSegmentoRuta,
        });

        // Cloudinary si hay credenciales; si no (desarrollo y pruebas), el almacén simulado.
        $this->app->bind(AlmacenImagenes::class, fn () => filled(config('services.cloudinary.cloud_name'))
            ? new AlmacenCloudinary
            : new AlmacenSimulado);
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
        // Carga de imágenes: por tienda, para que una tienda no degrade a las demás.
        RateLimiter::for('imagenes', fn (Request $request) => Limit::perMinute(20)->by('tienda:'.$request->user()?->tienda_id));
    }
}
