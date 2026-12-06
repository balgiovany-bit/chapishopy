<?php

namespace App\Providers;

use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\CampoProducto;
use App\Models\Categoria;
use App\Models\EspecificacionProducto;
use App\Models\ImagenProducto;
use App\Models\Marca;
use App\Models\Opcion;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\ValorOpcion;
use App\Models\Variante;
use App\Models\VarianteValor;
use App\Multitienda\ContextoImpersonacion;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\EstrategiaResolucion;
use App\Multitienda\Resolucion\PorDominioPropio;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Multitienda\Resolucion\PorSubdominio;
use App\Servicios\Catalogo\Imagenes\AlmacenCloudinary;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Catalogo\Imagenes\AlmacenSimulado;
use App\Servicios\Fiscal\Certificacion\Certificador;
use App\Servicios\Fiscal\Certificacion\CertificadorSimulado;
use App\Servicios\Fiscal\Nit\ConsultaNit;
use App\Servicios\Fiscal\Nit\ConsultaNitSimulada;
use App\Servicios\Panel\ServicioDesbloqueo;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use App\Servicios\Plataforma\ServicioComunicados;
use App\Servicios\Vitrina\CacheVitrina;
use App\Servicios\Vitrina\UbicacionesVitrina;
use App\View\Composers\CompositorVitrina;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        // Certificación FEL simulada hasta tener contrato con un certificador (config/fel.php).
        $this->app->bind(Certificador::class, CertificadorSimulado::class);
        // Nombre a partir del NIT: lo da el certificador contratado; mientras tanto, simulado.
        $this->app->bind(ConsultaNit::class, ConsultaNitSimulada::class);

        // Fotos: Cloudinary si hay credenciales; si no, el volumen compartido. Las pruebas usan el simulado.
        $this->app->bind(AlmacenImagenes::class, fn () => match (config('services.imagenes.almacen')) {
            'simulado' => new AlmacenSimulado,
            'local' => new AlmacenLocal,
            'cloudinary' => new AlmacenCloudinary,
            default => filled(config('services.cloudinary.cloud_name')) ? new AlmacenCloudinary : new AlmacenLocal,
        });
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Permisos del equipo de plataforma: los decide RolPlataforma. Un usuario de otro guard no los tiene.
        foreach (RolPlataforma::PERMISOS as $permiso) {
            Gate::define($permiso, fn ($usuario) => $usuario instanceof AdministradorPlataforma && $usuario->puede($permiso));
        }

        // Detecta consultas N+1 y atributos no cargados fuera de producción.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        Paginator::defaultView('partials.paginacion');

        $this->configurarLimitesDeTasa();
        $this->invalidarVitrinaAlEditarCatalogo();

        View::composer('components.layouts.vitrina', CompositorVitrina::class);
        // En el checkout, al elegir recoger: el enlace al mapa solo si la página existe.
        View::composer('vitrina.checkout', fn ($vista) => $vista->with('hayUbicaciones', app(UbicacionesVitrina::class)->hay(app(ContextoTienda::class)->tienda())));
        // Comunicados de la plataforma, arriba de cada pantalla del panel de las tiendas.
        View::composer('components.layouts.panel', fn ($vista) => $vista->with('comunicadosPlataforma', app(ServicioComunicados::class)->vigentes()));
        // Candados del menú mientras la tienda se pone en marcha (el servidor los hace cumplir con panel.desbloqueo).
        // Número de la campanita: avisos sin leer del usuario de cada área.
        View::composer('components.layouts.panel', fn ($vista) => $vista->with('notificacionesSinLeer', auth('web')->user()?->unreadNotifications()->count() ?? 0));
        View::composer('components.layouts.plataforma', fn ($vista) => $vista->with('notificacionesSinLeer', auth('plataforma')->user()?->unreadNotifications()->count() ?? 0));
        // Botón de la demostración: solo lo ve quien puede administrar tiendas.
        View::composer('components.layouts.plataforma', fn ($vista) => $vista->with('demostracion', auth('plataforma')->user()?->can(RolPlataforma::TIENDAS)
            ? app(ServicioDemostracion::class)->tiendas()
            : null));
        View::composer('components.layouts.panel', function ($vista) {
            $contexto = app(ContextoTienda::class);
            $vista->with('bloqueosPanel', $contexto->tieneTienda() ? app(ServicioDesbloqueo::class)->bloqueos($contexto->tienda()) : []);
        });
    }

    /**
     * Todo lo que la vitrina muestra invalida su caché al guardarse o borrarse.
     * Los cambios de stock (que no disparan eventos) los invalida
     * ServicioInventario.
     */
    private function invalidarVitrinaAlEditarCatalogo(): void
    {
        $invalidar = function (Model $modelo) {
            $tiendaId = $modelo->getAttributes()['tienda_id'] ?? app(ContextoTienda::class)->id();

            if ($tiendaId !== null) {
                app(CacheVitrina::class)->invalidar((int) $tiendaId);
            }
        };

        foreach ([Producto::class, Variante::class, Categoria::class, Marca::class, ImagenProducto::class, Opcion::class, ValorOpcion::class, VarianteValor::class, TiendaApariencia::class, Pagina::class, CampoProducto::class, EspecificacionProducto::class] as $modelo) {
            $modelo::saved($invalidar);
            $modelo::deleted($invalidar);
        }

        // El directorio público depende de la tienda (nombre, estado, rubro) y de su suscripción.
        foreach ([Tienda::class, Suscripcion::class] as $modelo) {
            $modelo::saved(fn () => Cache::forget('directorio:tiendas'));
        }
    }

    /**
     * Además de estos límites por IP, el servicio de inicio de sesión limita
     * por cuenta (correo + IP) y el desafío de doble factor por usuario.
     */
    private function configurarLimitesDeTasa(): void
    {
        RateLimiter::for('inicio-sesion', fn (Request $request) => Limit::perMinute((int) config('plataforma.limites.ingreso_ip', 10))->by($request->ip()));
        RateLimiter::for('dos-factores', fn (Request $request) => Limit::perMinute(10)->by($request->session()->getId().'|'.$request->ip()));
        RateLimiter::for('contrasena', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('registro', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        // Quejas de compradores sin cuenta: abiertas al público, así que con tope por dirección.
        RateLimiter::for('quejas', fn (Request $request) => Limit::perHour(20)->by($request->ip()));
        // Carga de imágenes: por tienda, para que una tienda no degrade a las demás.
        RateLimiter::for('imagenes', fn (Request $request) => Limit::perMinute(20)->by('tienda:'.$request->user()?->tienda_id));
        // Exportar a Excel recorre tablas enteras: holgado para uso normal, corto para un script.
        RateLimiter::for('exportaciones', fn (Request $request) => Limit::perMinute(10)->by('exportar:'.$request->user()?->getAuthIdentifier()));
        // La vista previa al lado del editor de páginas se refresca sola (con espera de 1.5 s).
        RateLimiter::for('vista-previa', fn (Request $request) => Limit::perMinute(60)->by('vista-previa:'.$request->user()?->getAuthIdentifier()));
        // La campanita pregunta cada 30 s mientras la pestaña está a la vista: holgura para varias pestañas.
        RateLimiter::for('campanita', fn (Request $request) => Limit::perMinute(20)->by('campanita:'.$request->user()?->getMorphClass().':'.$request->user()?->getAuthIdentifier()));
        // El editor de la tienda refresca su vista previa con cada cambio (con espera de por medio).
        RateLimiter::for('editor-vista-previa', fn (Request $request) => Limit::perMinute(90)->by('editor:'.$request->user()?->getAuthIdentifier()));
        // Vitrina: por visitante y por tienda. El límite por tienda evita que una degrade a las demás.
        // Corre antes de resolver la tienda, así que se identifica por el slug o el host, sin consultar.
        // Los de la vitrina salen de config/plataforma.php: la prueba de carga los sube porque todos sus usuarios comparten una IP.
        $limite = fn (string $clave) => (int) config('plataforma.limites.'.$clave);
        RateLimiter::for('busqueda', fn (Request $request) => [
            Limit::perMinute($limite('busqueda_ip'))->by('busqueda:ip:'.$request->ip()),
            Limit::perMinute($limite('busqueda_tienda'))->by('busqueda:tienda:'.($request->route('tienda') ?? $request->getHost())),
        ]);
        // Comprobantes que sube el comprador: por visitante y por tienda.
        RateLimiter::for('imagenes-vitrina', fn (Request $request) => [
            Limit::perMinute(10)->by('imagenes-vitrina:ip:'.$request->ip()),
            Limit::perMinute(120)->by('imagenes-vitrina:tienda:'.($request->route('tienda') ?? $request->getHost())),
        ]);
        // Webhooks: por token (cada tienda tiene el suyo) y por IP.
        RateLimiter::for('webhooks', fn (Request $request) => [
            Limit::perMinute(120)->by('webhook:token:'.$request->route('token')),
            Limit::perMinute(300)->by('webhook:ip:'.$request->ip()),
        ]);
        // Consulta del NIT en el checkout: con un certificador real cada consulta cuesta y permite sondear NIT ajenos.
        RateLimiter::for('consulta-nit', fn (Request $request) => [
            Limit::perMinute(15)->by('consulta-nit:ip:'.$request->ip()),
            Limit::perHour(60)->by('consulta-nit:sesion:'.$request->session()->getId()),
        ]);
        RateLimiter::for('checkout', fn (Request $request) => [
            Limit::perMinute($limite('checkout_ip'))->by('checkout:ip:'.$request->ip()),
            Limit::perMinute($limite('checkout_tienda'))->by('checkout:tienda:'.($request->route('tienda') ?? $request->getHost())),
        ]);
        RateLimiter::for('carrito', fn (Request $request) => [
            Limit::perMinute($limite('carrito_ip'))->by('carrito:ip:'.$request->ip()),
            Limit::perMinute($limite('carrito_tienda'))->by('carrito:tienda:'.($request->route('tienda') ?? $request->getHost())),
        ]);
    }
}
