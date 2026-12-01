<?php

namespace App\Servicios\Catalogo;

use App\Models\CampoProducto;
use App\Models\EspecificacionProducto;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Campos de producto de la tienda activa: los básicos de su rubro, los que
 * agrega el dueño (limitados por el plan) y los valores de cada producto.
 * Todo corre dentro del ámbito de la tienda.
 */
class ServicioCamposProducto
{
    /** Rubros cuyos campos básicos ya se crearon: así un campo borrado no vuelve. */
    public const CLAVE_SEMBRADOS = 'campos_rubro_sembrados';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioLimitesPlan $limites,
    ) {}

    /** @return Collection<int, CampoProducto> */
    public function campos(): Collection
    {
        return CampoProducto::orderBy('orden')->orderBy('id')
            ->get(['id', 'tienda_id', 'nombre', 'tipo', 'opciones', 'unidad', 'ayuda', 'origen', 'obligatorio', 'orden']);
    }

    /**
     * Crea los campos básicos del rubro de la tienda la primera vez que se
     * necesitan. Si cambia de rubro, agrega los nuevos sin tocar los que hay.
     */
    public function asegurarBasicos(Tienda $tienda): void
    {
        $rubro = $tienda->rubro;
        if ($rubro === null || in_array($rubro->value, $this->rubrosSembrados(), true)) {
            return;
        }

        try {
            DB::transaction(function () use ($tienda, $rubro) {
                Tienda::whereKey($tienda->id)->lockForUpdate()->first();

                $sembrados = $this->rubrosSembrados();
                if (in_array($rubro->value, $sembrados, true)) {
                    return;
                }

                // Un campo con el mismo nombre, vivo o borrado por el dueño, no se repite ni se revive.
                $existentes = CampoProducto::withTrashed()->pluck('nombre')->map(fn (string $nombre) => mb_strtolower($nombre))->all();
                $orden = (int) CampoProducto::max('orden');

                foreach ($rubro->camposBasicos() as $basico) {
                    if (in_array(mb_strtolower($basico['nombre']), $existentes, true)) {
                        continue;
                    }
                    $campo = new CampoProducto([
                        'nombre' => $basico['nombre'],
                        'tipo' => $basico['tipo'],
                        'opciones' => $basico['opciones'] ?? null,
                        'unidad' => $basico['unidad'] ?? null,
                        'ayuda' => $basico['ayuda'] ?? null,
                        'orden' => ++$orden,
                    ]);
                    $campo->origen = 'rubro';
                    $campo->save();
                }

                TiendaConfiguracion::updateOrCreate(
                    ['clave' => self::CLAVE_SEMBRADOS],
                    ['valor' => implode(',', [...$sembrados, $rubro->value])],
                );
            });
        } catch (UniqueConstraintViolationException) {
            // Otra petición los sembró al mismo tiempo: ya están.
        }
    }

    /**
     * @param  array{nombre: string, tipo: string, opciones?: ?list<string>, unidad?: ?string, ayuda?: ?string, obligatorio?: bool}  $datos
     *
     * @throws LimitePlanExcedido
     * @throws ReglaCatalogo
     */
    public function crearPropio(array $datos): CampoProducto
    {
        try {
            return DB::transaction(function () use ($datos) {
                $tienda = Tienda::whereKey($this->contexto->id())->lockForUpdate()->with('suscripcionVigente.plan')->firstOrFail();
                $limite = $this->limites->planDe($tienda)?->limite_campos_propios;

                if ($limite !== null && CampoProducto::where('origen', 'propio')->count() >= $limite) {
                    throw new LimitePlanExcedido($limite === 0
                        ? 'Su plan no incluye campos propios. Con un plan de pago puede agregar los datos que quiera a sus productos.'
                        : "Su plan permite {$limite} campos propios. Borre alguno o cambie de plan.");
                }

                $this->verificarNombreLibre($datos['nombre']);

                $campo = new CampoProducto([
                    'nombre' => $datos['nombre'],
                    'tipo' => $datos['tipo'],
                    'opciones' => $datos['tipo'] === 'lista' ? $datos['opciones'] : null,
                    'unidad' => $datos['tipo'] === 'numero' ? ($datos['unidad'] ?? null) : null,
                    'ayuda' => $datos['ayuda'] ?? null,
                    'obligatorio' => (bool) ($datos['obligatorio'] ?? false),
                    'orden' => (int) CampoProducto::max('orden') + 1,
                ]);
                $campo->origen = 'propio';
                $campo->save();

                return $campo;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Ya existe un campo con ese nombre.');
        }
    }

    /**
     * El tipo no cambia después de creado: cambiarlo dejaría valores inválidos.
     *
     * @param  array{nombre: string, opciones?: ?list<string>, unidad?: ?string, ayuda?: ?string, obligatorio?: bool}  $datos
     *
     * @throws ReglaCatalogo
     */
    public function actualizar(CampoProducto $campo, array $datos): void
    {
        if (mb_strtolower($datos['nombre']) !== mb_strtolower($campo->nombre)) {
            $this->verificarNombreLibre($datos['nombre']);
        }

        $campo->fill([
            'nombre' => $datos['nombre'],
            'ayuda' => $datos['ayuda'] ?? null,
            'obligatorio' => (bool) ($datos['obligatorio'] ?? false),
        ]);
        if ($campo->tipo === 'lista' && ! empty($datos['opciones'])) {
            $campo->opciones = $datos['opciones'];
        }
        if ($campo->tipo === 'numero') {
            $campo->unidad = $datos['unidad'] ?? null;
        }

        try {
            $campo->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Ya existe un campo con ese nombre.');
        }
    }

    /** Borrado lógico: el campo deja de pedirse y de mostrarse; los valores quedan guardados. */
    public function eliminar(CampoProducto $campo): void
    {
        $campo->delete();
    }

    /**
     * Revisa los valores que llegan del formulario contra el tipo de cada
     * campo de la tienda. Un campo de otra tienda no existe para el scope y se
     * rechaza. Devuelve los valores normalizados; los vacíos, como null.
     *
     * @param  array<int|string, mixed>  $valores  id del campo => valor
     * @return array<int, ?string>
     *
     * @throws ValidationException
     */
    public function validarValores(array $valores): array
    {
        $campos = $this->campos()->keyBy('id');
        $errores = [];
        $limpios = [];

        foreach ($valores as $id => $valor) {
            if (! $campos->has((int) $id)) {
                $errores["especificaciones.{$id}"] = 'Ese dato no existe en su tienda.';
            }
        }

        foreach ($campos as $id => $campo) {
            $texto = trim((string) ($valores[$id] ?? $valores[(string) $id] ?? ''));

            if ($texto === '') {
                if ($campo->obligatorio) {
                    $errores["especificaciones.{$id}"] = "Complete «{$campo->nombre}»: es obligatorio.";
                }
                $limpios[$id] = null;

                continue;
            }

            [$normalizado, $error] = $this->normalizar($campo, $texto);
            if ($error !== null) {
                $errores["especificaciones.{$id}"] = $error;
            }
            $limpios[$id] = $normalizado;
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        return $limpios;
    }

    /**
     * Guarda los valores ya validados. Llamar dentro de una transacción.
     *
     * @param  array<int, ?string>  $limpios
     */
    public function guardarValores(Producto $producto, array $limpios): void
    {
        $actuales = $producto->especificaciones()->get(['id', 'tienda_id', 'producto_id', 'campo_producto_id', 'valor'])->keyBy('campo_producto_id');

        foreach ($limpios as $campoId => $valor) {
            $actual = $actuales->get($campoId);

            if ($valor === null) {
                $actual?->delete();

                continue;
            }

            if ($actual === null) {
                $nueva = new EspecificacionProducto(['valor' => $valor]);
                $nueva->producto()->associate($producto);
                $nueva->campo_producto_id = $campoId;
                $nueva->save();
            } elseif ($actual->valor !== $valor) {
                $actual->update(['valor' => $valor]);
            }
        }
    }

    /** @return array{0: ?string, 1: ?string} [valor normalizado, mensaje de error] */
    private function normalizar(CampoProducto $campo, string $texto): array
    {
        return match ($campo->tipo) {
            'numero' => preg_match('/^-?\d{1,9}(\.\d{1,4})?$/', $numero = str_replace(',', '.', $texto)) === 1
                ? [$numero, null]
                : [null, "«{$campo->nombre}» debe ser un número, por ejemplo 2015 o 2.5."],
            'lista' => in_array($texto, $campo->opciones ?? [], true)
                ? [$texto, null]
                : [null, "Elija «{$campo->nombre}» de la lista."],
            'si_no' => in_array($texto, ['0', '1'], true)
                ? [$texto, null]
                : [null, "Elija sí o no en «{$campo->nombre}»."],
            default => mb_strlen($texto) <= 255
                ? [$texto, null]
                : [null, "«{$campo->nombre}» admite hasta 255 caracteres."],
        };
    }

    /** @return list<string> */
    private function rubrosSembrados(): array
    {
        $valor = (string) TiendaConfiguracion::where('clave', self::CLAVE_SEMBRADOS)->value('valor');

        return $valor === '' ? [] : explode(',', $valor);
    }

    /** @throws ReglaCatalogo */
    private function verificarNombreLibre(string $nombre): void
    {
        if (CampoProducto::where('nombre', $nombre)->exists()) {
            throw new ReglaCatalogo('Ya existe un campo con ese nombre.');
        }
    }
}
