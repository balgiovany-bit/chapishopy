<?php

namespace App\Servicios\Panel;

use App\Models\Categoria;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\User;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Vitrina\TemaVitrina;

/**
 * Los pasos para poner una tienda en marcha, en orden. Un paso se habilita
 * cuando están hechos los esenciales que lo anteceden; así la persona avanza
 * de uno en uno y no abre su tienda a medias. Los sugeridos (colores, páginas)
 * no detienen a los siguientes.
 *
 * Se llama dentro del ámbito de la tienda: las consultas pasan por el scope.
 */
class ServicioPuestaEnMarcha
{
    /** El paso del recorrido de inicio donde el dueño cumple cada uno. */
    private const EN_EL_RECORRIDO = [
        'rubro' => 'tienda', 'datos' => 'tienda', 'categorias' => 'categoria', 'productos' => 'producto',
        'envios' => 'entrega', 'apariencia' => 'estilo',
    ];

    public function __construct(private readonly ServicioMetodosPago $metodosPago) {}

    /**
     * @return list<array{clave: string, texto: string, ayuda: string, esencial: bool, hecho: bool, estado: string, ruta: ?string, asistente: ?string, permiso: string}>
     */
    public function pasos(Tienda $tienda, ?User $usuario = null): array
    {
        $pasos = [
            ['dos_factores', 'Proteja su cuenta con verificación en dos pasos', 'Un código del teléfono además de la contraseña.', false,
                fn () => (bool) $usuario?->tieneDosFactoresActivos(), 'panel.dos-factores.edit', 'dueno'],
            ['rubro', 'Elija el tipo de tienda', 'Con esto le preparamos los datos que piden sus productos.', true,
                fn () => $tienda->rubro !== null, 'panel.tienda.edit', 'dueno'],
            ['datos', 'Complete los datos fiscales y de contacto', 'NIT, teléfono y municipio, para facturar y para que le escriban.', true,
                fn () => filled($tienda->nit) && filled($tienda->telefono) && filled($tienda->municipio_id), 'panel.tienda.edit', 'dueno'],
            ['categorias', 'Cree sus categorías', 'Los grupos de su catálogo: cada producto va en una. Las subcategorías son opcionales.', true,
                fn () => Categoria::exists(), 'panel.categorias.index', 'catalogo'],
            ['productos', 'Publique sus productos', 'Al menos uno, con foto, precio y existencias.', true,
                fn () => Producto::visiblesEnVitrina()->exists(), 'panel.productos.index', 'catalogo'],
            ['envios', 'Configure envíos y cobros', 'A dónde entrega y cómo le pagan.', true,
                fn () => $this->tieneEnviosYCobros(), 'panel.envios.index', 'dueno'],
            ['apariencia', 'Dé a su vitrina sus colores y su logo', 'Recomendado: así su tienda se ve suya.', false,
                fn () => $this->tieneAparienciaPropia(), 'panel.apariencia.edit', 'dueno'],
            ['paginas', 'Escriba sus páginas de envíos y devoluciones', 'Recomendado: dan confianza al comprador.', false,
                fn () => Pagina::where('publicada', true)->exists(), 'panel.paginas.create', 'catalogo'],
        ];

        $resultado = [];
        $faltaEsencial = false;

        foreach ($pasos as [$clave, $texto, $ayuda, $esencial, $comprobar, $ruta, $permiso]) {
            $hecho = $comprobar();
            $resultado[] = [
                'clave' => $clave, 'texto' => $texto, 'ayuda' => $ayuda, 'esencial' => $esencial, 'hecho' => $hecho,
                'estado' => $hecho ? 'hecho' : ($faltaEsencial ? 'bloqueado' : 'pendiente'),
                'ruta' => $ruta, 'asistente' => self::EN_EL_RECORRIDO[$clave] ?? null, 'permiso' => $permiso,
            ];
            $faltaEsencial = $faltaEsencial || ($esencial && ! $hecho);
        }

        $abierta = $tienda->esPublica();
        $resultado[] = [
            'clave' => 'abrir', 'texto' => 'Abra su tienda al público', 'ayuda' => 'Desde aquí mismo, cuando lo esencial esté listo.',
            'esencial' => true, 'hecho' => $abierta,
            'estado' => $abierta ? 'hecho' : ($faltaEsencial ? 'bloqueado' : 'pendiente'),
            'ruta' => null, 'asistente' => null, 'permiso' => 'dueno',
        ];

        return $resultado;
    }

    /**
     * Lo esencial que falta para abrir, en palabras para el dueño.
     *
     * @return list<string>
     */
    public function faltantesParaAbrir(Tienda $tienda): array
    {
        $nombres = [
            'rubro' => 'elegir el tipo de tienda',
            'datos' => 'completar los datos fiscales y de contacto',
            'categorias' => 'crear al menos una categoría',
            'productos' => 'publicar al menos un producto',
            'envios' => 'configurar envíos y cobros',
        ];

        return collect($this->pasos($tienda))
            ->filter(fn (array $paso) => isset($nombres[$paso['clave']]) && ! $paso['hecho'])
            ->map(fn (array $paso) => $nombres[$paso['clave']])
            ->values()
            ->all();
    }

    /** Con a dónde entregar y cómo cobrar, la tienda ya puede recibir pedidos. */
    private function tieneEnviosYCobros(): bool
    {
        return (TarifaEnvio::where('activa', true)->exists() || PuntoRetiro::where('activo', true)->exists())
            && $this->metodosPago->disponibles() !== [];
    }

    private function tieneAparienciaPropia(): bool
    {
        return TiendaApariencia::query()
            ->where(fn ($q) => $q->whereNotNull('logo_public_id')->orWhere('color_primario', '!=', TemaVitrina::PRIMARIO_POR_DEFECTO))
            ->exists();
    }
}
