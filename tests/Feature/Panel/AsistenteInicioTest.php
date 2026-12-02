<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Enums\PlantillaVitrina;
use App\Enums\RubroTienda;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Asistente de inicio: un recorrido de una tarea por pantalla para poner la
 * tienda en marcha y personalizarla. Cada paso guarda por los mismos
 * servicios que el panel, solo en la tienda del dueño, y al final abre la
 * tienda si lo esencial está listo.
 */
class AsistenteInicioTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'nueva', 'nombre' => 'Repuestos Xela', 'estado' => EstadoTienda::Borrador]);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->actingAs($this->duenoDe($this->tienda), 'web');
    }

    private function enEsta(\Closure $consulta): mixed
    {
        return $this->enTienda($this->tienda, $consulta);
    }

    /** Los pasos van en orden: estos atajos dejan hecho lo que antecede al que se prueba. */
    private function completarDatos(): void
    {
        $this->tienda->forceFill(['rubro' => RubroTienda::Repuestos, 'nit' => $this->nitValido(), 'telefono' => '55551234',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id])->save();
    }

    private function completarHastaProducto(): void
    {
        $this->completarDatos();
        $this->crearProductoSimple($this->tienda, 'Pastillas', categoria: $this->crearCategoria($this->tienda, 'Frenos'));
    }

    private function completarLoEsencial(): void
    {
        $this->completarHastaProducto();
        $this->crearTarifa($this->tienda, $this->guatemala, null, '35.00');
    }

    public function test_el_dueno_ve_el_recorrido_y_el_tablero_lo_invita(): void
    {
        $this->get(route('panel.inicio'))->assertOk()
            ->assertSee('Empezar el recorrido')
            ->assertSee(route('panel.asistente.mostrar'), false);

        $this->get(route('panel.asistente.mostrar'))->assertOk()
            ->assertSee('Bienvenido')
            ->assertSee('Paso 1 de 9');

        $this->completarLoEsencial();
        foreach (['tienda', 'categoria', 'producto', 'entrega', 'cobro', 'estilo', 'portada', 'abrir'] as $numero => $paso) {
            $this->get(route('panel.asistente.mostrar', $paso))->assertOk()->assertSee('Paso '.($numero + 2).' de 9');
        }
        $this->get(route('panel.asistente.mostrar', 'inventado'))->assertNotFound();

        $this->actingAs($this->crearEmpleado($this->tienda), 'web')->get(route('panel.asistente.mostrar'))->assertForbidden();
    }

    public function test_paso_tienda_guarda_los_datos_solo_en_esta_tienda(): void
    {
        $this->post(route('panel.asistente.tienda'), [
            'rubro' => 'repuestos', 'telefono' => '5555 1234', 'nit' => '12345', 'regimen_fiscal' => 'general',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id, 'direccion' => '6a. avenida 1-20 zona 1',
        ])->assertSessionHasErrors('nit');

        $this->post(route('panel.asistente.tienda'), [
            'rubro' => 'repuestos', 'telefono' => '5555 1234', 'nit' => $this->nitValido(), 'regimen_fiscal' => 'general',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id, 'direccion' => '6a. avenida 1-20 zona 1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.asistente.mostrar', 'categoria'));

        $tienda = $this->tienda->refresh();
        $this->assertSame(RubroTienda::Repuestos, $tienda->rubro);
        $this->assertSame('55551234', $tienda->telefono);
        $this->assertSame($this->capital->id, $tienda->municipio_id);
        $this->assertNull($this->otra->refresh()->rubro);
    }

    public function test_paso_estilo_guarda_plantilla_paleta_y_logo(): void
    {
        $this->completarLoEsencial();
        $this->post(route('panel.asistente.estilo'), [
            'plantilla' => 'moderna', 'paleta' => '2', 'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.asistente.mostrar', 'portada'));

        $apariencia = $this->enEsta(fn () => TiendaApariencia::firstOrFail());
        $this->assertSame(PlantillaVitrina::Moderna, $apariencia->plantilla);
        $this->assertSame('#2F4B7C', $apariencia->color_primario);
        $this->assertNotNull($apariencia->logo_public_id);

        $this->post(route('panel.asistente.estilo'), ['plantilla' => 'moderna', 'paleta' => '99'])->assertSessionHasErrors('paleta');
    }

    public function test_paso_portada_aplica_un_diseno_con_su_titulo(): void
    {
        $this->completarLoEsencial();
        $guardada = fn () => $this->enEsta(fn () => PaginaInicio::desdeJson(TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->value('valor'), $this->tienda->id));

        $this->post(route('panel.asistente.portada'), [
            'diseno' => 'impacto', 'titulo' => 'Repuestos para su carro', 'subtitulo' => 'Envíos a todo Guatemala',
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.asistente.mostrar', 'abrir'));

        $portada = collect($guardada()->bloques)->firstWhere('tipo', 'portada');
        $this->assertSame('Repuestos para su carro', $portada->a('titulo'));
        $this->assertSame('Envíos a todo Guatemala', $portada->a('subtitulo'));

        // Un diseño que empieza con carrusel lleva el texto en su primera diapositiva.
        $this->post(route('panel.asistente.portada'), ['diseno' => 'catalogo', 'titulo' => 'Todo para su carro'])->assertSessionHasNoErrors();
        $carrusel = collect($guardada()->bloques)->firstWhere('tipo', 'carrusel');
        $this->assertSame('Todo para su carro', $carrusel->lista('diapositivas')[0]['titulo']);
    }

    public function test_paso_categoria_sugiere_segun_el_rubro_y_crea_varias(): void
    {
        $this->completarDatos();

        $this->get(route('panel.asistente.mostrar', 'categoria'))->assertOk()->assertSee('Frenos');

        $this->post(route('panel.asistente.categoria'), ['nombre' => 'Frenos'])->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.asistente.mostrar', 'categoria'));
        $this->post(route('panel.asistente.categoria'), ['nombre' => 'Motor'])->assertSessionHasNoErrors();

        $this->assertSame(['Frenos', 'Motor'], $this->enEsta(fn () => Categoria::orderBy('id')->pluck('nombre')->all()));
        $this->assertSame(0, $this->enTienda($this->otra, fn () => Categoria::count()));
    }

    /** Revisión del usuario (02/12/2026): las categorías se eligen pero no se podían deseleccionar. */
    public function test_paso_categoria_deja_quitar_la_que_se_eligio_por_error(): void
    {
        $this->completarDatos();
        $this->post(route('panel.asistente.categoria'), ['nombre' => 'Frenos']);
        $this->post(route('panel.asistente.categoria'), ['nombre' => 'Motor']);
        $motor = $this->enEsta(fn () => Categoria::where('nombre', 'Motor')->sole());

        $this->get(route('panel.asistente.mostrar', 'categoria'))->assertOk()->assertSee('Quitar «Motor»', false);

        $this->delete(route('panel.asistente.categoria.quitar', $motor))
            ->assertRedirect(route('panel.asistente.mostrar', 'categoria'))->assertSessionHas('exito');
        $this->assertSame(['Frenos'], $this->enEsta(fn () => Categoria::pluck('nombre')->all()));
        // Vuelve a la lista de ideas para elegirla otra vez si quiere.
        $this->get(route('panel.asistente.mostrar', 'categoria'))->assertOk()->assertSee('Motor');

        // Con productos no se quita: el producto se quedaría sin categoría.
        $frenos = $this->enEsta(fn () => Categoria::where('nombre', 'Frenos')->sole());
        $this->crearProductoSimple($this->tienda, 'Pastillas', categoria: $frenos);
        $this->delete(route('panel.asistente.categoria.quitar', $frenos))->assertSessionHas('error');
        $this->assertSame(['Frenos'], $this->enEsta(fn () => Categoria::pluck('nombre')->all()));

        // La de otra tienda no se toca.
        $ajena = $this->crearCategoria($this->otra, 'Ajena');
        $this->delete(route('panel.asistente.categoria.quitar', $ajena))->assertForbidden();
        $this->assertSame(1, $this->enTienda($this->otra, fn () => Categoria::count()));
    }

    public function test_paso_producto_crea_y_publica_con_foto_y_rechaza_una_categoria_ajena(): void
    {
        $this->completarDatos();
        $categoria = $this->crearCategoria($this->tienda, 'Frenos');
        $ajena = $this->crearCategoria($this->otra, 'Ajena');

        $this->post(route('panel.asistente.producto'), [
            'nombre' => 'Pastillas de freno', 'categoria_id' => $ajena->id, 'precio' => '150.00', 'stock' => '5',
        ])->assertSessionHasErrors('categoria_id');

        $this->post(route('panel.asistente.producto'), [
            'nombre' => 'Pastillas de freno', 'categoria_id' => $categoria->id, 'precio' => '150.00', 'stock' => '5',
            'descripcion_corta' => 'Para Toyota Hilux', 'foto' => UploadedFile::fake()->image('freno.jpg', 800, 800),
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.asistente.mostrar', 'producto'));

        $producto = $this->enEsta(fn () => Producto::with('imagenes')->where('nombre', 'Pastillas de freno')->sole());
        $this->assertTrue($producto->activo, 'Queda publicado');
        $this->assertCount(1, $producto->imagenes);
        $this->assertTrue($this->enEsta(fn () => Producto::visiblesEnVitrina()->exists()));
    }

    public function test_paso_entrega_crea_la_tarifa_para_todo_el_pais_y_el_punto_de_retiro(): void
    {
        $this->completarHastaProducto();
        $this->post(route('panel.asistente.entrega'), [
            'envio' => '1', 'costo' => '35.00', 'dias_estimados' => '3',
            'retiro' => '1', 'punto_nombre' => 'Bodega zona 1', 'punto_direccion' => '5a. calle 2-30 zona 1', 'punto_horario' => 'Lunes a sábado de 9 a 17',
            'punto_departamento_id' => $this->guatemala->id, 'punto_municipio_id' => $this->capital->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.asistente.mostrar', 'cobro'));

        $this->assertSame(2, $this->enEsta(fn () => TarifaEnvio::where('activa', true)->whereNull('municipio_id')->count()), 'Una por departamento');
        $this->assertTrue($this->enEsta(fn () => PuntoRetiro::where('nombre', 'Bodega zona 1')->exists()));

        // Repetirlo no duplica tarifas.
        $this->post(route('panel.asistente.entrega'), ['envio' => '1', 'costo' => '40.00'])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->enEsta(fn () => TarifaEnvio::count()));
        $this->assertSame(0, $this->enTienda($this->otra, fn () => TarifaEnvio::count()));

        $this->post(route('panel.asistente.entrega'), [])->assertSessionHasErrors('envio');
    }

    public function test_paso_cobro_guarda_transferencia_y_contra_entrega(): void
    {
        $this->completarHastaProducto();
        $this->post(route('panel.asistente.cobro'), [
            'transferencia' => '1', 'banco' => 'Banco Industrial', 'cuenta' => '123-456789-0', 'titular' => 'Repuestos Xela', 'contra_entrega' => '0',
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.asistente.mostrar', 'estilo'));

        $metodos = $this->enEsta(fn () => app(ServicioMetodosPago::class));
        $this->assertStringContainsString('123-456789-0', $this->enEsta(fn () => $metodos->instruccionesTransferencia()));
        $this->assertFalse($this->enEsta(fn () => $metodos->aceptaContraEntrega()));

        $this->post(route('panel.asistente.cobro'), ['transferencia' => '0', 'contra_entrega' => '0'])->assertSessionHasErrors('contra_entrega');
    }

    public function test_abrir_dice_que_falta_y_cuando_esta_listo_abre_la_tienda(): void
    {
        // Sin lo esencial, el paso final no se abre: lleva al primero que falta.
        $this->get(route('panel.asistente.mostrar', 'abrir'))->assertRedirect(route('panel.asistente.mostrar', 'tienda'));
        $this->post(route('panel.asistente.abrir'))->assertSessionHas('error');
        $this->assertSame(EstadoTienda::Borrador, $this->tienda->refresh()->estado);

        $this->completarLoEsencial();

        $this->get(route('panel.asistente.mostrar', 'abrir'))->assertOk()->assertSee('Abrir mi tienda al público');
        $this->post(route('panel.asistente.abrir'))->assertRedirect(route('panel.inicio'));

        $this->assertSame(EstadoTienda::Activa, $this->tienda->refresh()->estado);
        $this->get(route('panel.inicio'))->assertOk()->assertDontSee('Empezar el recorrido')->assertDontSee('Continuar el recorrido');
    }

    /**
     * Revisión del usuario (02/12/2026): botones duplicados. Cada pantalla
     * tiene una sola acción principal para avanzar.
     */
    public function test_cada_pantalla_tiene_un_solo_boton_para_seguir(): void
    {
        $this->completarHastaProducto();

        // Categorías y productos: el «Siguiente» de abajo, sin un segundo «Listo, seguir…».
        foreach (['categoria' => 'Productos', 'producto' => 'Entregas'] as $paso => $siguiente) {
            $html = $this->get(route('panel.asistente.mostrar', $paso))->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'Siguiente: '.$siguiente), "Paso {$paso}");
            $this->assertStringNotContainsString('Listo, seguir', $html, "Paso {$paso}");
        }

        // Un paso con formulario ya hecho: «Guardar y seguir» es la acción; pasar sin guardar es un enlace discreto.
        $html = $this->get(route('panel.asistente.mostrar', 'tienda'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Guardar y seguir'));
        $this->assertStringNotContainsString('Siguiente: Categorías', $html);
        $this->assertStringContainsString('Seguir sin cambios: Categorías', $html);

        // El tablero: «Continuar el recorrido» arriba, sin un «Hacerlo» que lleve al mismo lugar.
        $html = $this->get(route('panel.inicio'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Continuar el recorrido'));
        $this->assertStringNotContainsString('>Hacerlo', $html);
    }

    public function test_no_se_deja_para_despues_pero_se_retoma_desde_el_menu(): void
    {
        $this->get(route('panel.inicio'))->assertOk()
            ->assertDontSee('Lo haré por mi cuenta')
            ->assertSee('Empezar el recorrido');

        // Sigue disponible desde el menú, en el paso donde se quedó.
        $this->completarDatos();
        $this->get(route('panel.inicio'))->assertSee(route('panel.asistente.mostrar', 'categoria'), false);
        $this->get(route('panel.asistente.mostrar', 'categoria'))->assertOk();
    }
}
