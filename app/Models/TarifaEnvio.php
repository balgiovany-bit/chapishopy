<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Costo de envío a un municipio, o a todo un departamento si municipio_id es nulo. */
class TarifaEnvio extends Model
{
    use PerteneceATienda;

    protected $table = 'tarifas_envio';

    protected $fillable = ['costo', 'dias_estimados', 'monto_envio_gratis', 'activa'];

    protected function casts(): array
    {
        return [
            'costo' => 'decimal:2',
            'monto_envio_gratis' => 'decimal:2',
            'dias_estimados' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }
}
