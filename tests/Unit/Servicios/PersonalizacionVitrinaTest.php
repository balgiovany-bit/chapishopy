<?php

namespace Tests\Unit\Servicios;

use App\Enums\PlantillaVitrina;
use App\Servicios\Vitrina\PersonalizacionVitrina;
use App\Servicios\Vitrina\TemaVitrina;
use PHPUnit\Framework\TestCase;

/**
 * Lo que sale de la base vuelve a validarse al leerse: un valor raro (editado
 * a mano, de una versión anterior o corrupto) cae al valor por defecto y nunca
 * llega a la vista como algo que no esté en la lista blanca.
 */
class PersonalizacionVitrinaTest extends TestCase
{
    public function test_json_vacio_o_invalido_da_los_valores_por_defecto(): void
    {
        foreach ([null, '', 'no es json', '[1,2', '"texto"', '42', 'null'] as $valor) {
            $this->assertEquals(PersonalizacionVitrina::porDefecto(), PersonalizacionVitrina::desdeJson($valor), (string) $valor);
        }
    }

    public function test_valores_fuera_de_lista_caen_al_valor_por_defecto(): void
    {
        $leida = PersonalizacionVitrina::desdeJson(json_encode([
            'tipografia' => '"><script>',
            'esquinas' => 7,
            'fondo' => ['rojo'],
            'portada_estilo' => 'neón',
            'foto_producto' => null,
            'columnas' => 9,
            'pie' => 'transparente',
            'redes' => ['facebook' => 'javascript:alert(1)', 'myspace' => 'https://myspace.com/x', 'instagram' => 'https://instagram.com/ok'],
            'ventajas' => [['icono' => 'salir', 'texto' => 'x'], ['icono' => 'camion', 'texto' => str_repeat('a', 300)], 'basura', ['icono' => 'escudo', 'texto' => 'Pago seguro']],
            'secciones' => ['destacados', 'inexistente', 'destacados', 5, 'categorias'],
        ]));
        $defecto = PersonalizacionVitrina::porDefecto();

        $this->assertSame($defecto->tipografia, $leida->tipografia);
        $this->assertSame($defecto->esquinas, $leida->esquinas);
        $this->assertSame($defecto->fondo, $leida->fondo);
        $this->assertSame($defecto->portadaEstilo, $leida->portadaEstilo);
        $this->assertSame($defecto->fotoProducto, $leida->fotoProducto);
        $this->assertSame($defecto->columnas, $leida->columnas);
        $this->assertSame($defecto->pie, $leida->pie);
        $this->assertSame(['instagram' => 'https://instagram.com/ok'], $leida->redes);
        // Iconos fuera de lista y textos demasiado largos se descartan.
        $this->assertSame([['icono' => 'escudo', 'texto' => 'Pago seguro']], $leida->ventajas);
        // Sin repetidos ni claves desconocidas, en el orden guardado.
        $this->assertSame(['destacados', 'categorias'], $leida->secciones);
    }

    public function test_ida_y_vuelta_conserva_los_valores(): void
    {
        $original = PersonalizacionVitrina::desdeArreglo([
            'tipografia' => 'elegante',
            'esquinas' => 'rectas',
            'fondo' => 'blanco',
            'portada_estilo' => 'intensa',
            'foto_producto' => 'vertical',
            'columnas' => 3,
            'pie' => 'tenue',
            'mostrar_descripcion' => false,
            'whatsapp_flotante' => true,
            'anuncio' => 'Abierto de lunes a sábado',
            'portada_titulo' => 'Bienvenidos',
            'ventajas' => [['icono' => 'reloj', 'texto' => 'Entrega en 48 horas']],
            'secciones' => ['novedades', 'ventajas'],
            'redes' => ['youtube' => 'https://www.youtube.com/@cafe'],
        ]);

        $this->assertEquals($original, PersonalizacionVitrina::desdeJson(json_encode($original->aArreglo())));
        $this->assertSame(3, $original->columnas);
        $this->assertFalse($original->mostrarDescripcion);
    }

    public function test_las_paletas_sugeridas_se_leen_con_texto_blanco(): void
    {
        foreach (TemaVitrina::PALETAS as [$nombre, $principal, $acento]) {
            $this->assertMatchesRegularExpression(TemaVitrina::PATRON_COLOR, $principal);
            $this->assertMatchesRegularExpression(TemaVitrina::PATRON_COLOR, $acento);
            $this->assertGreaterThanOrEqual(4.5, TemaVitrina::contraste($principal, '#FFFFFF'), $nombre);
        }
    }

    public function test_las_opciones_segun_la_plantilla_se_resuelven_por_plantilla(): void
    {
        $defecto = PersonalizacionVitrina::porDefecto();

        $this->assertSame('plantilla', $defecto->tipografia);
        $this->assertSame(['instrument-sans'], $defecto->fuentes(PlantillaVitrina::Clasica));
        $this->assertSame(['instrument-sans', 'lora'], $defecto->fuentes(PlantillaVitrina::Minimalista));
        $this->assertSame('cuadrada', $defecto->fotoEfectiva(PlantillaVitrina::Clasica));
        $this->assertSame('vertical', $defecto->fotoEfectiva(PlantillaVitrina::Minimalista));
    }
}
