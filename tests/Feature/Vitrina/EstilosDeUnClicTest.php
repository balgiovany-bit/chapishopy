<?php

namespace Tests\Feature\Vitrina;

use App\Enums\FuncionPlan;
use App\Enums\PlantillaVitrina;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Vitrina\EstilosVitrina;
use App\Servicios\Vitrina\PersonalizacionVitrina;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Estilos de un clic (05/12/2026): combinaciones listas de plantilla, colores,
 * letra, esquinas, fondo, pie, botones y tarjeta. El botón solo llena los
 * campos de la pestaña Estilo; se ve en la vista previa, se deshace como
 * cualquier cambio y se guarda con «Guardar y aplicar cambios», pasando por
 * las mismas validaciones de siempre.
 */
class EstilosDeUnClicTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa', 'nombre' => 'Tienda Alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta', 'nombre' => 'Tienda Beta']);
    }

    public function test_cada_estilo_usa_solo_valores_de_las_listas_blancas(): void
    {
        $this->assertGreaterThanOrEqual(6, count(EstilosVitrina::ESTILOS));
        $this->assertSame(count(EstilosVitrina::ESTILOS), count(array_unique(array_column(EstilosVitrina::ESTILOS, 'nombre'))));
        $paletas = array_map(fn (array $p) => $p[1].$p[2], TemaVitrina::PALETAS);

        foreach (EstilosVitrina::ESTILOS as $estilo) {
            $this->assertNotNull(PlantillaVitrina::tryFrom($estilo['plantilla']), $estilo['nombre']);
            // Los colores son los de una paleta: ya se probó que se leen bien.
            $this->assertContains($estilo['color_primario'].$estilo['color_secundario'], $paletas, $estilo['nombre']);
            $this->assertNotSame('', $estilo['descripcion']);

            foreach ($estilo['vitrina'] as $campo => $valor) {
                $this->assertArrayHasKey($campo, PersonalizacionVitrina::OPCIONES, "{$estilo['nombre']}: {$campo}");
                $this->assertArrayHasKey($valor, PersonalizacionVitrina::OPCIONES[$campo], "{$estilo['nombre']}: {$campo}={$valor}");
            }
            // Leídos de vuelta no caen al valor por defecto.
            $leida = PersonalizacionVitrina::desdeArreglo($estilo['vitrina'])->aArreglo();
            $this->assertEquals($estilo['vitrina'], array_intersect_key($leida, $estilo['vitrina']), $estilo['nombre']);
        }
    }

    public function test_cada_boton_llena_solo_campos_que_existen_en_el_formulario(): void
    {
        $html = $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->get(route('panel.editor.edit', ['pestana' => 'estilo']))
            ->assertOk()
            ->assertSee('Estilos de un clic')
            ->getContent();

        [$xpath, $formulario] = $this->formulario($html);
        $botones = $xpath->query('.//button[@data-estilo]', $formulario);
        $this->assertSame(count(EstilosVitrina::ESTILOS), $botones->length);

        foreach ($botones as $boton) {
            $campos = json_decode($boton->getAttribute('data-estilo'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertArrayHasKey('apariencia[plantilla]', $campos);
            $this->assertArrayHasKey('apariencia[vitrina][tipografia]', $campos);

            foreach ($campos as $nombre => $valor) {
                $entradas = $xpath->query('.//input[@name="'.$nombre.'"]', $formulario);
                $this->assertGreaterThan(0, $entradas->length, "No hay campo {$nombre}");
                if ($entradas->item(0)->getAttribute('type') === 'radio') {
                    $this->assertSame(1, $xpath->query('.//input[@name="'.$nombre.'"][@value="'.$valor.'"]', $formulario)->length, "{$nombre}={$valor}");
                }
            }
        }
    }

    public function test_aplicar_un_estilo_y_guardar_cambia_solo_esa_tienda(): void
    {
        $estilo = collect(EstilosVitrina::ESTILOS)->firstWhere('nombre', 'Boutique');
        $this->assertNotNull($estilo);

        $html = $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))->assertOk()->getContent();
        $campos = array_replace($this->camposDelFormulario($html), EstilosVitrina::campos($estilo, FuncionPlan::cases()));
        parse_str(http_build_query($campos), $datos);

        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]])] + $datos)
            ->assertOk();

        $apariencia = $this->enTienda($this->alfa, fn () => TiendaApariencia::firstOrFail());
        $this->assertSame($estilo['color_primario'], $apariencia->color_primario);
        $this->assertSame($estilo['plantilla'], $apariencia->plantilla->value);
        $guardada = $this->enTienda($this->alfa, fn () => app(ServicioApariencia::class)->personalizacion()->aArreglo());
        $this->assertEquals($estilo['vitrina'], array_intersect_key($guardada, $estilo['vitrina']));

        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk()->assertSee('--color-tienda: '.$estilo['color_primario'], false);
        $this->get(route('vitrina.portada', ['tienda' => 'beta']))->assertOk()->assertDontSee('--color-tienda: '.$estilo['color_primario'], false);
        $this->assertNotSame($estilo['color_primario'], $this->enTienda($this->beta, fn () => TiendaApariencia::firstOrCreate([]))->color_primario);
    }

    public function test_sin_tipografias_en_el_plan_el_estilo_no_cambia_la_letra(): void
    {
        $this->alfa->suscripcionVigente()->firstOrFail()->plan->forceFill(['funciones' => []])->save();

        $html = $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->get(route('panel.editor.edit', ['pestana' => 'estilo']))
            ->assertOk()
            ->getContent();

        [$xpath, $formulario] = $this->formulario($html);
        $botones = $xpath->query('.//button[@data-estilo]', $formulario);
        $this->assertSame(count(EstilosVitrina::ESTILOS), $botones->length);
        foreach ($botones as $boton) {
            $campos = json_decode($boton->getAttribute('data-estilo'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertArrayNotHasKey('apariencia[vitrina][tipografia]', $campos);
            $this->assertArrayHasKey('apariencia[color_primario]', $campos);
        }

        $this->assertArrayNotHasKey('apariencia[vitrina][tipografia]', EstilosVitrina::campos(EstilosVitrina::ESTILOS[0], []));
    }

    /** @return array{0: \DOMXPath, 1: \DOMNode} */
    private function formulario(string $html): array
    {
        $documento = new \DOMDocument;
        @$documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xpath = new \DOMXPath($documento);
        $formulario = $xpath->query('//form[@data-ajustes-tienda]')->item(0);
        $this->assertNotNull($formulario);

        return [$xpath, $formulario];
    }

    /** @return array<string, string> nombre => valor, con la regla de FormData: casillas y radios marcados, gana el último. */
    private function camposDelFormulario(string $html): array
    {
        [$xpath, $formulario] = $this->formulario($html);

        $campos = [];
        foreach ($xpath->query('.//input[@name] | .//select[@name]', $formulario) as $campo) {
            $nombre = $campo->getAttribute('name');
            if ($campo->nodeName === 'select') {
                $elegida = $xpath->query('.//option[@selected]', $campo)->item(0);
                $campos[$nombre] = $elegida?->getAttribute('value') ?? '';

                continue;
            }
            if (in_array($campo->getAttribute('type'), ['radio', 'checkbox'], true) && ! $campo->hasAttribute('checked')) {
                continue;
            }
            $campos[$nombre] = $campo->getAttribute('value');
        }

        return $campos;
    }
}
