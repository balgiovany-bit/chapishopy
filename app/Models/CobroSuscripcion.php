<?php

namespace App\Models;

use App\Enums\MetodoCobro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo que de verdad entró por la suscripción de una tienda. Registro de la
 * plataforma, no dato de la tienda (excepción en ModelosOperativosTest): solo
 * lo ve el superadministrador. No se borra; se anula con motivo.
 */
class CobroSuscripcion extends Model
{
    protected $table = 'cobros_suscripcion';

    protected $fillable = ['monto', 'cobrado_el', 'periodo_desde', 'periodo_hasta', 'metodo', 'referencia', 'notas'];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'cobrado_el' => 'date',
            'periodo_desde' => 'date',
            'periodo_hasta' => 'date',
            'metodo' => MetodoCobro::class,
            'anulado_at' => 'datetime',
        ];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'registrado_por');
    }

    /** @param  Builder<self>  $consulta */
    public function scopeVigentes(Builder $consulta): void
    {
        $consulta->whereNull('anulado_at');
    }

    public function anulado(): bool
    {
        return $this->anulado_at !== null;
    }
}
