<?php

namespace App\Servicios\Panel;

use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Vitrina\Bloques\Disenos;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Http\UploadedFile;

/**
 * Asistente de inicio: el recorrido de una tarea por pantalla para poner la
 * tienda en marcha y personalizarla. No guarda nada propio salvo su estado
 * (empezado, dejado para después o terminado); cada paso usa los servicios de
 * siempre. Se llama dentro del ámbito de la tienda.
 */
class ServicioAsistenteInicio
{
    public const CLAVE = 'asistente_inicio';

    public const TERMINADO = 'terminado';

    /**
     * En el mismo orden que la lista del tablero y que el desbloqueo del panel:
     * primero lo que hace falta para vender, después el estilo.
     *
     * @var array<string, array{titulo: string, resumen: string}>
     */
    public const PASOS = [
        'bienvenida' => ['titulo' => 'Bienvenida', 'resumen' => 'Qué va a lograr'],
        'tienda' => ['titulo' => 'Su tienda', 'resumen' => 'Qué vende y sus datos fiscales'],
        'categoria' => ['titulo' => 'Categorías', 'resumen' => 'Cómo ordena sus productos'],
        'producto' => ['titulo' => 'Productos', 'resumen' => 'Lo que vende'],
        'entrega' => ['titulo' => 'Entregas', 'resumen' => 'Envío o retiro en tienda'],
        'cobro' => ['titulo' => 'Cobros', 'resumen' => 'Cómo le pagan'],
        'estilo' => ['titulo' => 'Su estilo', 'resumen' => 'Plantilla, colores y logo'],
        'portada' => ['titulo' => 'Su portada', 'resumen' => 'Lo primero que ve el comprador'],
        'abrir' => ['titulo' => 'Abrir la tienda', 'resumen' => 'Revisar y publicar'],
    ];

    /** Los pasos sin los que no se avanza. Estilo y portada son recomendados: se pueden saltar. */
    public const ESENCIALES = ['tienda', 'categoria', 'producto', 'entrega', 'cobro', 'abrir'];

    public function __construct(
        private readonly ServicioPuestaEnMarcha $puestaEnMarcha,
        private readonly ServicioEditorTienda $editor,
        private readonly ServicioMetodosPago $metodosPago,
    ) {}

    public function estado(): ?string
    {
        return TiendaConfiguracion::where('clave', self::CLAVE)->value('valor');
    }

    /** 'terminado' cuando la tienda abre. (Las tiendas anteriores pueden tener 'omitido', que ya no se usa.) */
    public function marcar(string $estado): void
    {
        TiendaConfiguracion::updateOrCreate(['clave' => self::CLAVE], ['valor' => $estado]);
    }

    /** El tablero invita al recorrido mientras la tienda no ha abierto nunca. Es obligatorio: no se deja para después. */
    public function debeInvitar(Tienda $tienda): bool
    {
        return ! $tienda->esPublica() && ! $tienda->estaSuspendida() && $this->estado() !== self::TERMINADO;
    }

    /**
     * Qué pasos están hechos, con la misma lógica que el tablero.
     *
     * @return array<string, bool>
     */
    public function hechos(Tienda $tienda): array
    {
        $pasos = collect($this->puestaEnMarcha->pasos($tienda))->pluck('hecho', 'clave');

        return [
            'bienvenida' => true,
            'tienda' => (bool) ($pasos['rubro'] && $pasos['datos']),
            'estilo' => (bool) $pasos['apariencia'],
            'portada' => TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->exists(),
            'categoria' => (bool) $pasos['categorias'],
            'producto' => (bool) $pasos['productos'],
            'entrega' => (bool) $pasos['envios'],
            'cobro' => $this->metodosPago->disponibles() !== [],
            'abrir' => $tienda->esPublica(),
        ];
    }

    /** El primer paso sin hacer, para «Continuar el recorrido». */
    public function siguientePendiente(Tienda $tienda): string
    {
        $hechos = $this->hechos($tienda);

        // En el orden del recorrido (PASOS), no en el de hechos(): si no, tras los datos mandaba a «Su estilo».
        return collect(array_keys(self::PASOS))->first(fn (string $paso) => ! $hechos[$paso]) ?? 'abrir';
    }

    /** El primer paso esencial sin hacer: a donde se manda a quien intenta saltárselo. */
    public function pasoPendienteEsencial(Tienda $tienda): string
    {
        $hechos = $this->hechos($tienda);

        return collect(self::ESENCIALES)->first(fn (string $paso) => ! $hechos[$paso]) ?? 'abrir';
    }

    /**
     * Un paso se puede abrir si ya está hecho o si no hay un esencial pendiente
     * antes que él. Así el recorrido va en orden, pero lo hecho se puede repasar.
     */
    public function permitido(Tienda $tienda, string $paso): bool
    {
        if ($paso === 'bienvenida' || $this->hechos($tienda)[$paso]) {
            return true;
        }
        $claves = array_keys(self::PASOS);

        return array_search($paso, $claves, true) <= array_search($this->pasoPendienteEsencial($tienda), $claves, true);
    }

    public function siguienteDe(string $paso): ?string
    {
        $claves = array_keys(self::PASOS);
        $posicion = array_search($paso, $claves, true);

        return $posicion === false ? null : ($claves[$posicion + 1] ?? null);
    }

    /**
     * Aplica un diseño listo a la página de inicio, con el título, la
     * descripción y la imagen que escribió el comercio: en la portada, o en la
     * primera diapositiva si el diseño empieza con un carrusel.
     */
    public function aplicarDiseno(string $clave, string $titulo, ?string $subtitulo, ?UploadedFile $imagen): void
    {
        $bloques = Disenos::bloques($clave);
        $imagenId = $imagen ? $this->editor->subirImagen($imagen) : null;
        $propios = array_filter(['titulo' => $titulo, 'subtitulo' => $subtitulo, 'imagen' => $imagenId], fn ($valor) => $valor !== null && $valor !== '');

        foreach ($bloques as $i => $bloque) {
            if ($bloque['tipo'] === 'portada') {
                $bloques[$i]['ajustes'] = array_merge($bloque['ajustes'], $propios);

                break;
            }
            if ($bloque['tipo'] === 'carrusel' && isset($bloque['ajustes']['diapositivas'][0])) {
                $bloques[$i]['ajustes']['diapositivas'][0] = array_merge($bloque['ajustes']['diapositivas'][0], $propios);

                break;
            }
        }

        $this->editor->guardar($bloques);
    }

    /** Las instrucciones de transferencia, armadas con lo que escribió el comercio. */
    public function instruccionesTransferencia(string $banco, string $cuenta, string $titular, ?string $tipo): string
    {
        return trim("Banco: {$banco}\nCuenta ".($tipo ?: 'monetaria').": {$cuenta}\nA nombre de: {$titular}\n\nDespués de pagar, suba la foto de su comprobante en su pedido.");
    }
}
