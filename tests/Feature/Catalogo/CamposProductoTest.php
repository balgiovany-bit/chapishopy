<?php

namespace Tests\Feature\Catalogo;

use App\Enums\RubroTienda;
use App\Models\CampoProducto;
use App\Models\EspecificacionProducto;
use App\Models\Producto;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Campos de producto según el tipo de tienda. Cada tienda recibe los básicos
 * de su rubro (un repuesto pide el vehículo y el año) y, en planes de pago,
 * agrega los suyos. Los valores se guardan con el producto y la vitrina los
 * muestra. Una tienda nunca ve ni usa los campos de otra.
 */
class CamposProductoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function tienda(string $slug, RubroTienda $rubro, ?int $limitePropios = 10): Tienda
    {
        $tienda = $this->crearTiendaPublica(['slug' => $slug, 'rubro' => $rubro]);
        $tienda->suscripcionVigente->plan->update(['limite_campos_propios' => $limitePropios]);

        return $tienda->refresh();
    }

    /** @return Collection<int, CampoProducto> */
    private function camposDe(Tienda $tienda)
    {
        return $this->enTienda($tienda, fn () => CampoProducto::orderBy('orden')->get());
    }

    private function campo(Tienda $tienda, string $nombre): ?CampoProducto
    {
        return $this->camposDe($tienda)->firstWhere('nombre', $nombre);
    }

    public function test_cada_tienda_recibe_los_campos_basicos_de_su_rubro(): void
    {
        $repuestos = $this->tienda('repuestos-xela', RubroTienda::Repuestos);
        $ropa = $this->tienda('ropa-xela', RubroTienda::Ropa);

        $this->actingAs($this->duenoDe($repuestos))->get(route('panel.campos.index'))->assertOk()
            ->assertSee('Marca del vehículo')
            ->assertSee('Año desde')
            ->assertDontSee('Corte');

        $this->crearCategoria($ropa, 'Blusas');
        $this->actingAs($this->duenoDe($ropa), 'web')->get(route('panel.productos.create'))->assertOk()
            ->assertSee('Género')
            ->assertDontSee('Marca del vehículo');

        $this->assertSame(
            array_column(RubroTienda::Repuestos->camposBasicos(), 'nombre'),
            $this->camposDe($repuestos)->pluck('nombre')->all(),
        );
        $this->assertTrue($this->camposDe($repuestos)->every(fn (CampoProducto $c) => $c->origen === 'rubro'));
    }

    /** Pedido del usuario (02/12/2026): las armerías son un tipo de tienda propio. */
    public function test_la_armeria_es_un_tipo_de_tienda_con_sus_campos_y_categorias(): void
    {
        $this->get(route('registro.create'))->assertOk()->assertSee('Armería');

        $armeria = $this->tienda('armeria-xela', RubroTienda::Armeria);
        $this->tienda('otra', RubroTienda::Ropa);
        $this->actingAs($this->duenoDe($armeria))->get(route('panel.campos.index'))->assertOk()->assertSee('Calibre');

        $this->assertSame(
            array_column(RubroTienda::Armeria->camposBasicos(), 'nombre'),
            $this->camposDe($armeria)->pluck('nombre')->all(),
        );
        $this->assertContains('Calibre', $this->camposDe($armeria)->pluck('nombre')->all());
        $this->assertContains('Limpieza y mantenimiento', RubroTienda::Armeria->categoriasSugeridas());
    }

    public function test_cambiar_de_rubro_agrega_los_basicos_nuevos_sin_borrar_los_anteriores(): void
    {
        $tienda = $this->tienda('tienda-mixta', RubroTienda::Libros);
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.campos.index'))->assertOk();

        $tienda->forceFill(['rubro' => RubroTienda::Joyeria])->save();
        $this->get(route('panel.campos.index'))->assertOk();

        $nombres = $this->camposDe($tienda)->pluck('nombre');
        $this->assertContains('Autor', $nombres);
        $this->assertContains('Hipoalergénico', $nombres);
        $this->assertSame($nombres->unique()->count(), $nombres->count(), 'No se repite ningún campo');
    }

    public function test_un_campo_basico_borrado_no_vuelve_a_aparecer(): void
    {
        $tienda = $this->tienda('repuestos-xela', RubroTienda::Repuestos);
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.campos.index'))->assertOk();

        $this->delete(route('panel.campos.destroy', $this->campo($tienda, 'Posición')))->assertRedirect();
        $this->get(route('panel.campos.index'))->assertOk()->assertDontSee('>Posición<', false);

        $this->assertNull($this->campo($tienda, 'Posición'));
        $this->assertTrue($this->enTienda($tienda, fn () => CampoProducto::onlyTrashed()->where('nombre', 'Posición')->exists()));
    }

    public function test_el_plan_gratis_no_agrega_campos_propios_y_el_de_pago_hasta_su_limite(): void
    {
        $gratis = $this->tienda('gratis', RubroTienda::Ropa, limitePropios: 0);
        $pago = $this->tienda('pago', RubroTienda::Ropa, limitePropios: 1);
        $sinLimite = $this->tienda('sin-limite', RubroTienda::Ropa, limitePropios: null);

        $this->actingAs($this->duenoDe($gratis))->post(route('panel.campos.store'), ['nombre' => 'Temporada', 'tipo' => 'texto'])
            ->assertSessionHas('error', fn (string $m) => str_contains($m, 'plan'));
        $this->assertNull($this->campo($gratis, 'Temporada'));

        $this->actingAs($this->duenoDe($pago), 'web')->post(route('panel.campos.store'), ['nombre' => 'Temporada', 'tipo' => 'lista', 'opciones' => "Verano\nInvierno"])
            ->assertSessionHasNoErrors()->assertSessionHas('exito');
        $this->assertSame(['Verano', 'Invierno'], $this->campo($pago, 'Temporada')->opciones);
        $this->assertSame('propio', $this->campo($pago, 'Temporada')->origen);

        $this->post(route('panel.campos.store'), ['nombre' => 'Colección', 'tipo' => 'texto'])
            ->assertSessionHas('error', fn (string $m) => str_contains($m, '1'));

        $this->actingAs($this->duenoDe($sinLimite), 'web');
        foreach (['Uno', 'Dos', 'Tres'] as $nombre) {
            $this->post(route('panel.campos.store'), ['nombre' => $nombre, 'tipo' => 'si_no'])->assertSessionHas('exito');
        }
    }

    public function test_los_valores_se_guardan_con_el_producto_y_la_vitrina_los_muestra(): void
    {
        $tienda = $this->tienda('repuestos-xela', RubroTienda::Repuestos);
        $this->tienda('otra', RubroTienda::Repuestos);
        $producto = $this->crearProductoSimple($tienda, 'Bomba de agua');
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.productos.edit', $producto))->assertOk()->assertSee('Marca del vehículo');

        $this->put(route('panel.productos.update', $producto), [
            'nombre' => 'Bomba de agua',
            'especificaciones' => [
                $this->campo($tienda, 'Marca del vehículo')->id => ' Toyota ',
                $this->campo($tienda, 'Año desde')->id => '2015',
                $this->campo($tienda, 'Estado')->id => 'Nuevo',
                $this->campo($tienda, 'Número de parte')->id => '',
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $valores = $this->enTienda($tienda, fn () => EspecificacionProducto::where('producto_id', $producto->id)->with('campo')->get()->pluck('valor', 'campo.nombre')->all());
        $this->assertEqualsCanonicalizing(['Marca del vehículo' => 'Toyota', 'Año desde' => '2015', 'Estado' => 'Nuevo'], $valores, 'Se recorta el texto y un valor vacío no se guarda');

        $this->get(route('vitrina.producto', ['tienda' => 'repuestos-xela', 'producto' => $producto->slug]))->assertOk()
            ->assertSee('Especificaciones')
            ->assertSeeInOrder(['Marca del vehículo', 'Toyota', 'Año desde', '2015'])
            ->assertDontSee('Número de parte');
    }

    public function test_se_rechazan_valores_que_no_corresponden_al_tipo_del_campo(): void
    {
        $tienda = $this->tienda('repuestos-xela', RubroTienda::Repuestos);
        $this->tienda('otra', RubroTienda::Repuestos);
        $producto = $this->crearProductoSimple($tienda, 'Bomba de agua');
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.campos.index'));
        $anio = $this->campo($tienda, 'Año desde');
        $estado = $this->campo($tienda, 'Estado');

        $this->put(route('panel.productos.update', $producto), [
            'nombre' => 'Bomba de agua',
            'especificaciones' => [$anio->id => 'dos mil quince', $estado->id => 'Robado'],
        ])->assertSessionHasErrors(["especificaciones.{$anio->id}", "especificaciones.{$estado->id}"]);

        $this->assertFalse($this->enTienda($tienda, fn () => EspecificacionProducto::exists()));
    }

    public function test_un_campo_obligatorio_vacio_se_rechaza(): void
    {
        $tienda = $this->tienda('repuestos-xela', RubroTienda::Repuestos);
        $this->tienda('otra', RubroTienda::Repuestos);
        $producto = $this->crearProductoSimple($tienda, 'Bomba de agua');
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.campos.index'));
        $marca = $this->campo($tienda, 'Marca del vehículo');

        $this->put(route('panel.campos.update', $marca), ['nombre' => 'Marca del vehículo', 'obligatorio' => '1'])->assertSessionHasNoErrors();

        $this->put(route('panel.productos.update', $producto), ['nombre' => 'Bomba de agua', 'especificaciones' => [$marca->id => '']])
            ->assertSessionHasErrors("especificaciones.{$marca->id}");
    }

    public function test_no_se_usan_ni_editan_campos_de_otra_tienda(): void
    {
        $propia = $this->tienda('propia', RubroTienda::Repuestos);
        $ajena = $this->tienda('ajena', RubroTienda::Repuestos);
        $this->actingAs($this->duenoDe($ajena))->get(route('panel.campos.index'));
        $campoAjeno = $this->campo($ajena, 'Marca del vehículo');
        $producto = $this->crearProductoSimple($propia, 'Bomba de agua');

        $this->actingAs($this->duenoDe($propia), 'web');
        $this->put(route('panel.campos.update', $campoAjeno), ['nombre' => 'Robado'])->assertForbidden();
        $this->delete(route('panel.campos.destroy', $campoAjeno))->assertForbidden();

        $this->put(route('panel.productos.update', $producto), [
            'nombre' => 'Bomba de agua',
            'especificaciones' => [$campoAjeno->id => 'Toyota'],
        ])->assertSessionHasErrors("especificaciones.{$campoAjeno->id}");

        $this->assertSame('Marca del vehículo', $this->campo($ajena, 'Marca del vehículo')->nombre);
        $this->assertFalse($this->enTienda($propia, fn () => EspecificacionProducto::exists()));
        $this->assertFalse($this->enTienda($ajena, fn () => EspecificacionProducto::exists()));
    }

    public function test_el_empleado_ve_los_campos_pero_no_los_cambia(): void
    {
        $tienda = $this->tienda('repuestos-xela', RubroTienda::Repuestos);
        $this->tienda('otra', RubroTienda::Repuestos);
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.campos.index'));
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado, 'web')->get(route('panel.campos.index'))->assertOk();
        $this->post(route('panel.campos.store'), ['nombre' => 'Nuevo', 'tipo' => 'texto'])->assertForbidden();
        $this->delete(route('panel.campos.destroy', $this->campo($tienda, 'Estado')))->assertForbidden();
    }
}
