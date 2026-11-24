<?php

namespace App\Providers;

use App\Multitienda\ContextoTienda;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una por petición o por job; nunca se arrastra al siguiente.
        $this->app->scoped(ContextoTienda::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Detecta consultas N+1 y atributos inexistentes fuera de producción.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());
    }
}
