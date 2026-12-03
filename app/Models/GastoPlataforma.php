<?php

namespace App\Models;

use App\Enums\CategoriaGasto;
use App\Enums\PeriodicidadGasto;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Lo que paga la plataforma, en quetzales o dólares. El tipo de cambio queda
 * guardado con el gasto, así el balance de un mes pasado no cambia cuando
 * cambia el dólar. No pertenece a ninguna tienda (excepción en
 * ModelosOperativosTest). Borrado lógico.
 */
class GastoPlataforma extends Model
{
    use SoftDeletes;

    protected $table = 'gastos_plataforma';

    protected $fillable = ['concepto', 'categoria', 'proveedor', 'monto', 'moneda', 'tipo_cambio', 'periodicidad', 'vigente_desde', 'vigente_hasta', 'notas'];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaGasto::class,
            'periodicidad' => PeriodicidadGasto::class,
            'monto' => 'decimal:2',
            'tipo_cambio' => 'decimal:4',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'registrado_por');
    }

    /**
     * Los que tocan algún día del mes: empezaron antes de que termine y no
     * terminaron antes de que empiece.
     *
     * @param  Builder<self>  $consulta
     */
    public function scopeVigentesEn(Builder $consulta, CarbonInterface $mes): void
    {
        $consulta->whereDate('vigente_desde', '<=', $mes->copy()->endOfMonth())
            ->where(fn (Builder $q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $mes->copy()->startOfMonth()));
    }

    /** Monto en quetzales, sin redondear (seis decimales): se redondea una vez, al total. */
    public function montoEnQuetzales(): string
    {
        return bcmul((string) $this->monto, (string) $this->tipo_cambio, 6);
    }

    /**
     * Lo que este gasto pesa en el mes, en quetzales y sin redondear. Mensual:
     * completo. Anual: la doceava parte. Única: completo, solo en su mes.
     */
    public function pesoEnMes(CarbonInterface $mes): string
    {
        return match ($this->periodicidad) {
            PeriodicidadGasto::Mensual => $this->montoEnQuetzales(),
            PeriodicidadGasto::Anual => bcdiv($this->montoEnQuetzales(), '12', 6),
            PeriodicidadGasto::Unica => $this->vigente_desde->isSameMonth($mes) ? $this->montoEnQuetzales() : '0',
        };
    }

    public function enDolares(): bool
    {
        return $this->moneda === 'USD';
    }
}
