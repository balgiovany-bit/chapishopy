<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Imagen del comprobante que sube el comprador y su revisión por el comercio. */
class ComprobanteTransferencia extends Model
{
    use PerteneceATienda;

    protected $table = 'comprobantes_transferencia';

    protected $fillable = ['public_id'];

    protected function casts(): array
    {
        return ['validado_at' => 'datetime'];
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function validador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validado_por');
    }

    public function enRevision(): bool
    {
        return $this->validado_at === null && $this->rechazado_motivo === null;
    }
}
