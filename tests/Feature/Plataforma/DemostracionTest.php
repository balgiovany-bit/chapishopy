<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoPedido;
use App\Enums\EstadoTienda;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenSimulado;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use Database\Seeders\PlanesSeeder;
use Database\Seeders\UbicacionesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Las tres tiendas de demostración: se cargan una vez, quedan ocultas, el
 * botón del superadministrador las muestra u oculta, y no tocan a ninguna
 * tienda real. Sin Faker, porque en producción no está instalado.
 */
class DemostracionTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PlanesSeeder::class, UbicacionesSeeder::class]);
    }

    private function servicio(): ServicioDemostracion
    {
        return app(ServicioDemostracion::class);
    }

    private function en(string $slug, \Closure $callback): mixed
    {
        return app(ContextoTienda::class)->ejecutarEn(Tienda::where('slug', $slug)->sole(), $callback);
    }

    public function test_carga_tres_tiendas_ocultas_con_catalogo_clientes_historial_y_resenas(): void
    {
        $real = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        $this->servicio()->cargar();

        $this->assertSame(DatosDemostracion::slugs(), Tienda::whereIn('slug', DatosDemostracion::slugs())->orderBy('id')->pluck('slug')->all());
        $this->assertTrue(Tienda::whereIn('slug', DatosDemostracion::slugs())->get()->every(fn ($t) => $t->estado === EstadoTienda::Suspendida));
        $this->assertFalse($this->servicio()->visible());

        foreach (DatosDemostracion::slugs() as $slug) {
            [$productos, $clientes, $pedidos, $entregados, $resenas] = $this->en($slug, fn () => [
                Producto::count(), Cliente::count(), Pedido::count(),
                Pedido::where('estado', EstadoPedido::Entregado)->count(), Resena::count(),
            ]);
            $this->assertGreaterThanOrEqual(10, $productos, $slug);
            $this->assertSame(count(DatosDemostracion::CLIENTES), $clientes, $slug);
            $this->assertSame(count(DatosDemostracion::PEDIDOS), $pedidos, $slug);
            $this->assertGreaterThan(5, $entregados, $slug);
            $this->assertSame(count(DatosDemostracion::RESENAS), $resenas, $slug);
        }

        // El historial tiene fecha de cuando ocurrió, no de hoy.
        $this->assertTrue($this->en('moda-la-ceiba', fn () => Pedido::where('created_at', '<', now()->subDays(50))->exists()));

        // En la armería, Armas y Municiones son «solo vitrina» como categoría: nada de ahí se vende en línea.
        $this->assertSame(['Armas', 'Municiones'], $this->en('armeria-el-quetzal', fn () => Categoria::where('solo_vitrina', true)->orderBy('nombre')->pluck('nombre')->all()));
        $this->assertSame(0, $this->en('armeria-el-quetzal', fn () => Producto::whereHas('categoria', fn ($c) => $c->exigenSoloVitrina())->where('solo_vitrina', false)->count()));

        // La tienda real no se tocó.
        $this->assertSame(EstadoTienda::Activa, $real->refresh()->estado);
        $this->assertSame(0, app(ContextoTienda::class)->ejecutarEn($real, fn () => Pedido::count()));
    }

    public function test_cargar_de_nuevo_no_duplica_nada(): void
    {
        $this->servicio()->cargar();
        $this->servicio()->cargar();

        $this->assertSame(3, Tienda::whereIn('slug', DatosDemostracion::slugs())->count());
        $this->assertSame(count(DatosDemostracion::PEDIDOS), $this->en('tecno-kukulcan', fn () => Pedido::count()));
    }

    /** Para el servidor: cargarlas y mostrarlas sin entrar a la plataforma (pedido del usuario, 03/12/2026). */
    public function test_desde_la_consola_se_cargan_y_con_mostrar_quedan_a_la_vista(): void
    {
        $this->artisan('demo:cargar')->assertSuccessful();
        $this->assertTrue($this->servicio()->cargada());
        $this->assertFalse($this->servicio()->visible());

        // Ya cargadas: no se duplican y --mostrar las pone en el directorio.
        $this->artisan('demo:cargar', ['--mostrar' => true])->assertSuccessful();
        $this->assertSame(3, Tienda::whereIn('slug', DatosDemostracion::slugs())->count());
        $this->assertTrue($this->servicio()->visible());
        $this->get(route('directorio'))->assertSee('Armería El Quetzal')->assertSee('Moda La Ceiba')->assertSee('Tecno Kukulcán');
    }

    public function test_el_superadministrador_las_muestra_y_las_oculta_desde_su_boton(): void
    {
        $this->servicio()->cargar();
        $super = $this->crearAdministrador();

        $this->actingAs($super, 'plataforma')->get(route('plataforma.inicio'))
            ->assertOk()->assertSee('data-boton-demostracion', false)->assertSee('Mostrar tiendas')->assertSee('Entrar como dueño')
            // La tienda se abre en otra pestaña: la plataforma queda abierta en esta.
            ->assertSee('data-entrar-como-dueno target="_blank"', false);

        $this->patch(route('plataforma.demostracion.visibilidad'), ['visible' => '1'])->assertRedirect();
        $this->assertTrue($this->servicio()->visible());
        $this->get(route('directorio'))->assertSee('Moda La Ceiba');
        $this->get(route('vitrina.portada', ['tienda' => 'moda-la-ceiba']))->assertOk();

        $this->patch(route('plataforma.demostracion.visibilidad'), ['visible' => '0'])->assertRedirect();
        $this->assertFalse($this->servicio()->visible());
        $this->get(route('directorio'))->assertDontSee('Moda La Ceiba');
    }

    public function test_entrar_como_dueno_usa_la_impersonacion(): void
    {
        $this->servicio()->cargar();
        $this->servicio()->mostrar(true);
        $tienda = Tienda::where('slug', 'tecno-kukulcan')->sole();

        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $tienda), ['motivo' => ServicioDemostracion::MOTIVO])
            ->assertRedirect(route('panel.inicio'));

        $this->get(route('panel.pedidos.index'))->assertOk()->assertSee('Ana Lucía Pérez');
    }

    public function test_sin_cargar_el_boton_ofrece_cargarlas_y_lo_hace_en_la_cola(): void
    {
        $super = $this->crearAdministrador();

        $this->actingAs($super, 'plataforma')->get(route('plataforma.inicio'))->assertSee('Cargar tiendas de demostración');
        $this->post(route('plataforma.demostracion.cargar'))->assertRedirect();

        $this->assertTrue($this->servicio()->cargada());
    }

    public function test_solo_el_superadministrador_ve_y_usa_el_boton(): void
    {
        $this->servicio()->cargar();
        $soporte = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Soporte]);

        $this->actingAs($soporte, 'plataforma')->get(route('plataforma.inicio'))->assertDontSee('data-boton-demostracion', false);
        $this->patch(route('plataforma.demostracion.visibilidad'), ['visible' => '1'])->assertForbidden();
        $this->post(route('plataforma.demostracion.cargar'))->assertForbidden();
        $this->assertFalse($this->servicio()->visible());
    }

    public function test_la_foto_del_repositorio_se_sube_al_almacen(): void
    {
        // Las que no estén en el repositorio se crean para la prueba y se borran al final.
        $creadas = [];
        foreach ([PreparadorTiendaDemostracion::rutaFoto('moda-la-ceiba', 'Gorra bordada'), PreparadorTiendaDemostracion::rutaFotoCategoria('moda-la-ceiba', 'Calzado')] as $ruta) {
            if (! is_file($ruta)) {
                @mkdir(dirname($ruta), 0775, true);
                $lienzo = imagecreatetruecolor(20, 20);
                imagewebp($lienzo, $ruta);
                imagedestroy($lienzo);
                $creadas[] = $ruta;
            }
        }

        $almacen = new class extends AlmacenSimulado
        {
            /** @var list<string> */
            public array $subidas = [];

            public function subir(UploadedFile $archivo, string $carpeta): string
            {
                $this->subidas[] = $archivo->getClientOriginalName();

                return parent::subir($archivo, $carpeta);
            }
        };
        $this->app->instance(AlmacenImagenes::class, $almacen);

        try {
            $this->servicio()->cargar();
        } finally {
            array_map(unlink(...), $creadas);
        }

        $this->assertContains('gorra-bordada.webp', $almacen->subidas);
        $this->assertContains('calzado.webp', $almacen->subidas, 'La categoría principal lleva su foto.');
        $calzado = $this->enTienda(Tienda::where('slug', 'moda-la-ceiba')->sole(), fn () => Categoria::where('nombre', 'Calzado')->sole());
        $this->assertNotNull($calzado->imagen_public_id);
    }

    public function test_el_cargador_no_depende_de_faker(): void
    {
        $carpeta = app_path('Servicios/Plataforma/Demostracion');

        foreach (glob($carpeta.'/*.php') as $archivo) {
            $codigo = file_get_contents($archivo);
            $this->assertStringNotContainsString('fake(', $codigo, basename($archivo));
            $this->assertStringNotContainsString('::factory(', $codigo, basename($archivo));
            $this->assertStringNotContainsString('use Faker', $codigo, basename($archivo));
        }
    }
}
