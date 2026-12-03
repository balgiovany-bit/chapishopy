<?php

namespace App\Servicios\Plataforma\Demostracion;

use App\Enums\PlantillaVitrina;
use App\Enums\TipoCupon;
use App\Models\Categoria;
use App\Models\CredencialPasarela;
use App\Models\Cupon;
use App\Models\Departamento;
use App\Models\ImagenProducto;
use App\Models\Municipio;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\User;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioImagenes;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;
use App\Servicios\Contenido\ServicioPaginas;
use App\Servicios\Pagos\ServicioCredencialesPasarela;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Pedidos\ServicioCupones;
use App\Servicios\Pedidos\ServicioEnvios;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Prepara una tienda de demostración con los mismos servicios que usa el
 * panel (límites del plan, huellas, libro de inventario): catálogo con fotos,
 * vitrina y configuración de ventas. Se llama siempre dentro del ámbito de la
 * tienda (ContextoTienda::ejecutarEn). Lo usan el cargador de la demostración
 * y los seeders de desarrollo.
 */
class PreparadorTiendaDemostracion
{
    /** Para tiendas sin catálogo propio (en desarrollo, si se agregan más). */
    private const GENERICO = [
        'categorias' => ['Destacados' => [], 'Novedades' => []],
        'productos' => [
            ['Producto de muestra', 'Destacados', '99.00', 20, 'Hecho en Guatemala.', null, true],
            ['Artículo de temporada', 'Novedades', '149.50', 15, 'Disponible por tiempo limitado.', null, false],
        ],
        'combinados' => [],
    ];

    public function __construct(
        private readonly ServicioCategorias $categorias,
        private readonly ServicioProductos $productos,
        private readonly ServicioVariantes $variantes,
        private readonly ServicioImagenes $imagenes,
    ) {}

    /** Categorías con subcategorías y los productos del rubro, publicados y con foto. */
    public function catalogo(Tienda $tienda, User $dueno): void
    {
        $tienda->loadMissing('suscripcionVigente.plan');
        $catalogo = DatosDemostracion::CATALOGOS[$tienda->slug] ?? self::GENERICO;

        // Los productos van en la categoría más específica.
        $categorias = [];
        foreach ($catalogo['categorias'] as $padre => $hijas) {
            $principal = $this->categorias->crear(['nombre' => $padre, 'solo_vitrina' => in_array($padre, $catalogo['solo_vitrina'] ?? [], true)]);
            $this->fotoDeCategoria($tienda, $principal);
            $categorias[$padre] = $principal->id;
            foreach ($hijas as $hija) {
                $categorias[$hija] = $this->categorias->crear(['nombre' => $hija, 'parent_id' => $categorias[$padre]])->id;
            }
        }

        foreach ($catalogo['productos'] as $fila) {
            [$nombre, $categoria, $precio, $stock, $corta, $anterior, $destacado] = $fila;
            $producto = $this->productos->crear([
                'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                'descripcion_corta' => $corta, 'descripcion' => $this->descripcion($corta, $tienda->nombre),
                'tiene_opciones' => false, 'sku' => null, 'precio' => $precio, 'stock' => $stock,
                'solo_vitrina' => $fila[7] ?? false,
            ], $dueno);
            $this->terminar($tienda, $producto, $anterior, $destacado);
        }

        $limite = $tienda->suscripcionVigente?->plan?->limite_variantes_producto;

        foreach ($catalogo['combinados'] as [$nombre, $categoria, $opciones, $precio, $stock, $corta]) {
            $producto = $this->productos->crear([
                'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                'descripcion_corta' => $corta, 'descripcion' => $this->descripcion($corta, $tienda->nombre),
                'tiene_opciones' => true,
                'opciones' => array_map(fn ($opcion) => ['nombre' => $opcion[0], 'valores' => $opcion[1]], $opciones),
            ], $dueno);

            $huellas = array_column($this->variantes->combinacionesFaltantes($producto), 'huella');
            $this->variantes->generar($producto, array_slice($huellas, 0, $limite ?? count($huellas)), $precio, $stock, $dueno);
            $this->terminar($tienda, $producto, null, false);
        }
    }

    /** Plantilla, colores, un producto destacado y las páginas de envíos y devoluciones. Idempotente. */
    public function vitrina(Tienda $tienda, int $indice): void
    {
        $datos = DatosDemostracion::TIENDAS[$tienda->slug] ?? null;
        $paletas = array_column(DatosDemostracion::TIENDAS, 6);
        [$primario, $secundario] = $datos[6] ?? $paletas[$indice % count($paletas)];
        $plantilla = $datos[7] ?? PlantillaVitrina::cases()[$indice % count(PlantillaVitrina::cases())];

        TiendaApariencia::firstOrCreate([])->fill([
            'color_primario' => $primario,
            'color_secundario' => $secundario,
            'plantilla' => $plantilla,
        ])->save();

        $primero = Producto::where('activo', true)->orderBy('id')->first();
        if ($primero !== null && ! $primero->destacado) {
            $this->productos->actualizar($primero, ['nombre' => $primero->nombre, 'destacado' => true]);
        }

        foreach (DatosDemostracion::PAGINAS as $orden => [$titulo, $contenido]) {
            if (! Pagina::where('titulo', $titulo)->exists()) {
                app(ServicioPaginas::class)->crear(['titulo' => $titulo, 'contenido' => $contenido, 'publicada' => true, 'orden' => $orden]);
            }
        }
    }

    /** Tarifas de envío, puntos de retiro, cobros y cupones. Idempotente. */
    public function ventas(Tienda $tienda): void
    {
        $tienda->loadMissing(['municipio', 'dueno']);
        $envios = app(ServicioEnvios::class);

        foreach (DatosDemostracion::TARIFAS as [$departamentoNombre, $municipioNombre, $costo, $dias, $gratis]) {
            $departamento = Departamento::where('nombre', $departamentoNombre)->first();
            $municipio = $municipioNombre === null ? null : Municipio::where('departamento_id', $departamento?->id)->where('nombre', $municipioNombre)->first();

            if ($departamento === null || TarifaEnvio::where('departamento_id', $departamento->id)->where('municipio_id', $municipio?->id)->exists()) {
                continue;
            }

            $envios->guardarTarifa(null, [
                'departamento_id' => $departamento->id, 'municipio_id' => $municipio?->id,
                'costo' => $costo, 'dias_estimados' => $dias, 'monto_envio_gratis' => $gratis, 'activa' => true,
            ]);
        }

        // El resto del país, con una tarifa general por departamento.
        Departamento::orderBy('codigo')->get(['id'])->each(function (Departamento $departamento) use ($envios) {
            if (TarifaEnvio::where('departamento_id', $departamento->id)->whereNull('municipio_id')->doesntExist()) {
                $envios->guardarTarifa(null, [
                    'departamento_id' => $departamento->id, 'municipio_id' => null,
                    'costo' => '60.00', 'dias_estimados' => 4, 'monto_envio_gratis' => '600.00', 'activa' => true,
                ]);
            }
        });

        if ($tienda->municipio !== null && PuntoRetiro::doesntExist()) {
            $envios->guardarPunto(null, [
                'nombre' => 'Local de '.$tienda->nombre,
                'departamento_id' => $tienda->municipio->departamento_id,
                'municipio_id' => $tienda->municipio_id,
                'direccion' => $tienda->direccion ?? 'Dirección por confirmar',
                'latitud' => $tienda->latitud,
                'longitud' => $tienda->longitud,
                'horario' => 'Lunes a sábado de 9:00 a 18:00',
                'activo' => true,
            ]);

            // Sucursales de más, con su punto en el mapa («Dónde conseguirlo» en lo que solo está en vitrina).
            foreach (DatosDemostracion::SUCURSALES[$tienda->slug] ?? [] as [$nombre, $municipioNombre, $direccion, $latitud, $longitud]) {
                $municipio = Municipio::where('nombre', $municipioNombre)->firstOrFail();
                $envios->guardarPunto(null, [
                    'nombre' => $nombre, 'departamento_id' => $municipio->departamento_id, 'municipio_id' => $municipio->id,
                    'direccion' => $direccion, 'latitud' => $latitud, 'longitud' => $longitud,
                    'horario' => 'Lunes a viernes de 9:00 a 17:00, sábado de 9:00 a 13:00', 'activo' => true,
                ]);
            }
        }

        // Cobros: transferencia, contra entrega y, si está configurado, el simulador de pasarela.
        $metodos = app(ServicioMetodosPago::class);
        if (blank($metodos->instruccionesTransferencia())) {
            $metodos->guardar("Banco Industrial, cuenta monetaria 000-123456-7\nA nombre de {$tienda->nombre}", true);
        }
        if (config('pasarela.simulador') && filled(config('pasarela.llave_cifrado')) && CredencialPasarela::doesntExist() && $tienda->dueno !== null) {
            app(ServicioCredencialesPasarela::class)->guardar('simulador', 'pk_sim_'.Str::random(16), 'sk_sim_'.Str::random(32), $tienda->dueno);
        }

        $cupones = app(ServicioCupones::class);
        foreach ([
            ['BIENVENIDA10', TipoCupon::Porcentaje, '10', null],
            ['ENVIOGRATIS', TipoCupon::EnvioGratis, '0', '200.00'],
        ] as [$codigo, $tipo, $valor, $minimo]) {
            if (Cupon::where('codigo', $codigo)->doesntExist()) {
                $cupones->guardar(null, [
                    'codigo' => $codigo, 'tipo' => $tipo, 'valor' => $valor, 'monto_minimo' => $minimo,
                    'inicia_at' => now()->subDay(), 'activo' => true,
                ]);
            }
        }
    }

    /** La foto que bajó demo:fotos, si está en el repositorio. */
    public static function rutaFoto(string $slugTienda, string $nombreProducto): string
    {
        return DatosDemostracion::carpetaFotos().'/'.$slugTienda.'/'.Str::slug($nombreProducto).'.webp';
    }

    /** La foto de una categoría principal que bajó demo:fotos, si está en el repositorio. */
    public static function rutaFotoCategoria(string $slugTienda, string $nombreCategoria): string
    {
        return DatosDemostracion::carpetaFotos().'/'.$slugTienda.'/categorias/'.Str::slug($nombreCategoria).'.webp';
    }

    /** Sin foto en el repositorio, la categoría queda sin imagen y la vitrina usa la de su primer producto. */
    private function fotoDeCategoria(Tienda $tienda, Categoria $categoria): bool
    {
        $ruta = self::rutaFotoCategoria($tienda->slug, $categoria->nombre);
        if (! is_file($ruta)) {
            return false;
        }

        $this->categorias->cambiarImagen($categoria, new UploadedFile($ruta, basename($ruta), 'image/webp', null, true));

        return true;
    }

    /** Foto, precio anterior (oferta), destacado y publicado. */
    private function terminar(Tienda $tienda, Producto $producto, ?string $anterior, bool $destacado): void
    {
        $this->foto($tienda, $producto);

        if ($anterior !== null) {
            Variante::where('producto_id', $producto->id)->get()
                ->each(fn (Variante $variante) => $variante->forceFill(['precio_comparacion' => $anterior])->save());
        }

        if ($destacado) {
            $producto->forceFill(['destacado' => true])->save();
        }

        $this->productos->publicar($producto);
    }

    /**
     * Con la foto del repositorio, se sube al almacén como cualquier foto del
     * panel. Sin ella, un registro sin archivo: el almacén dibuja un relleno.
     */
    private function foto(Tienda $tienda, Producto $producto): void
    {
        $ruta = self::rutaFoto($tienda->slug, $producto->nombre);

        if (is_file($ruta)) {
            $this->imagenes->subir($producto, [new UploadedFile($ruta, basename($ruta), 'image/webp', null, true)], $producto->nombre);

            return;
        }

        $imagen = new ImagenProducto([
            'public_id' => 'tiendas/'.$producto->tienda_id.'/productos/'.Str::lower((string) Str::ulid()),
            'orden' => 1,
            'texto_alternativo' => $producto->nombre,
        ]);
        $imagen->producto()->associate($producto);
        $imagen->save();
    }

    /**
     * Cambia el relleno por la foto del repositorio en los productos de una
     * tienda de ejemplo ya cargada (demo:aplicar-fotos). Solo donde todas las
     * fotos del producto son relleno: una foto real que puso el dueño no se
     * toca. Corre dentro del contexto de la tienda. Devuelve cuántos cambió.
     *
     * @param  callable(string): bool  $guardada  Si un public_id tiene archivo.
     */
    public function reemplazarRelleno(Tienda $tienda, callable $guardada): int
    {
        $cambiados = 0;

        foreach (Producto::with('imagenes')->orderBy('id')->get() as $producto) {
            $ruta = self::rutaFoto($tienda->slug, $producto->nombre);
            if (! is_file($ruta) || $producto->imagenes->contains(fn (ImagenProducto $imagen) => $guardada($imagen->public_id))) {
                continue;
            }

            $producto->imagenes->each(fn (ImagenProducto $imagen) => $this->imagenes->eliminar($imagen));
            $this->imagenes->subir($producto, [new UploadedFile($ruta, basename($ruta), 'image/webp', null, true)], $producto->nombre);
            $cambiados++;
        }

        return $cambiados;
    }

    /**
     * Pone la foto del repositorio a las categorías principales de una tienda
     * de ejemplo ya cargada que no tienen imagen (demo:aplicar-fotos). Una
     * imagen que puso el dueño no se toca. Corre dentro del contexto de la
     * tienda. Devuelve cuántas cambió.
     */
    public function ponerFotosDeCategorias(Tienda $tienda): int
    {
        return Categoria::whereNull('parent_id')->whereNull('imagen_public_id')->orderBy('id')->get()
            ->filter(fn (Categoria $categoria) => $this->fotoDeCategoria($tienda, $categoria))
            ->count();
    }

    private function descripcion(string $corta, string $tienda): string
    {
        return $corta."\n\nPreparado y empacado por {$tienda}. Enviamos a toda Guatemala y cada pedido sale con su factura electrónica.";
    }
}
