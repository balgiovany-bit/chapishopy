<?php

namespace Tests\Feature\Multitienda;

use App\Multitienda\ContextoTienda;
use App\Multitienda\Excepciones\CambioDeTiendaProhibido;
use App\Multitienda\Excepciones\SinTiendaActiva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\Fixtures\NotaDePrueba;
use Tests\TestCase;

class AmbitoTiendaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        NotaDePrueba::crearTabla();
    }

    private function contexto(): ContextoTienda
    {
        return app(ContextoTienda::class);
    }

    public function test_sin_tienda_activa_no_devuelve_nada(): void
    {
        $tienda = $this->crearTienda();
        $this->contexto()->ejecutarEn($tienda, fn () => NotaDePrueba::create(['titulo' => 'A']));

        $this->assertFalse($this->contexto()->tieneTienda());
        $this->assertSame(0, NotaDePrueba::count());
        $this->assertNull(NotaDePrueba::first());
    }

    public function test_cada_tienda_ve_solo_lo_suyo(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();

        $this->contexto()->ejecutarEn($tiendaA, function () {
            NotaDePrueba::create(['titulo' => 'De A 1']);
            NotaDePrueba::create(['titulo' => 'De A 2']);
        });
        $notaB = $this->contexto()->ejecutarEn($tiendaB, fn () => NotaDePrueba::create(['titulo' => 'De B']));

        $this->contexto()->ejecutarEn($tiendaA, function () use ($notaB) {
            $this->assertSame(['De A 1', 'De A 2'], NotaDePrueba::orderBy('id')->pluck('titulo')->all());
            $this->assertNull(NotaDePrueba::find($notaB->id));
        });

        $this->contexto()->ejecutarEn($tiendaB, function () {
            $this->assertSame(['De B'], NotaDePrueba::pluck('titulo')->all());
        });
    }

    public function test_al_crear_se_asigna_la_tienda_del_contexto(): void
    {
        $tienda = $this->crearTienda();

        $nota = $this->contexto()->ejecutarEn($tienda, fn () => NotaDePrueba::create(['titulo' => 'X']));

        $this->assertSame($tienda->id, $nota->tienda_id);
    }

    public function test_tienda_id_no_se_puede_asignar_masivamente(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();

        $nota = $this->contexto()->ejecutarEn(
            $tiendaA,
            fn () => NotaDePrueba::create(['titulo' => 'X', 'tienda_id' => $tiendaB->id]),
        );

        $this->assertSame($tiendaA->id, $nota->tienda_id);
    }

    public function test_crear_sin_tienda_activa_falla(): void
    {
        $this->expectException(SinTiendaActiva::class);

        NotaDePrueba::create(['titulo' => 'Huérfana']);
    }

    public function test_crear_con_tienda_distinta_a_la_del_contexto_falla(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();

        $this->expectException(CambioDeTiendaProhibido::class);

        $this->contexto()->ejecutarEn($tiendaA, function () use ($tiendaB) {
            $nota = new NotaDePrueba(['titulo' => 'X']);
            $nota->tienda_id = $tiendaB->id;
            $nota->save();
        });
    }

    public function test_no_se_puede_mover_un_registro_a_otra_tienda(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();
        $nota = $this->contexto()->ejecutarEn($tiendaA, fn () => NotaDePrueba::create(['titulo' => 'X']));

        $this->expectException(CambioDeTiendaProhibido::class);

        $this->contexto()->ejecutarEn($tiendaA, function () use ($nota, $tiendaB) {
            $nota->tienda_id = $tiendaB->id;
            $nota->save();
        });
    }

    public function test_actualizacion_masiva_no_alcanza_otra_tienda(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();
        $this->contexto()->ejecutarEn($tiendaA, fn () => NotaDePrueba::create(['titulo' => 'A']));
        $this->contexto()->ejecutarEn($tiendaB, fn () => NotaDePrueba::create(['titulo' => 'B']));

        $afectadas = $this->contexto()->ejecutarEn(
            $tiendaA,
            fn () => NotaDePrueba::query()->update(['titulo' => 'Cambiado']),
        );

        $this->assertSame(1, $afectadas);
        $this->contexto()->ejecutarEn($tiendaB, function () {
            $this->assertSame('B', NotaDePrueba::first()->titulo);
        });
    }

    public function test_ejecutar_en_restaura_el_contexto_anterior_aunque_falle(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();
        $this->contexto()->establecer($tiendaA);

        try {
            $this->contexto()->ejecutarEn($tiendaB, function () {
                throw new \RuntimeException('falla');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame($tiendaA->id, $this->contexto()->id());
    }
}
