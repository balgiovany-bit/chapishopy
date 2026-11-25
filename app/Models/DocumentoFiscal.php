<?php

namespace App\Models;

use App\Enums\EstadoDocumentoFiscal;
use App\Enums\RegimenFiscal;
use App\Enums\TipoDte;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento tributario electrónico de un pedido. Lo crea y certifica
 * ServicioDocumentosFiscales; una vez certificado no se edita (se corrige con
 * una nota de crédito). Los montos y el XML son los que se emitieron.
 */
class DocumentoFiscal extends Model
{
    use PerteneceATienda;

    protected $table = 'documentos_fiscales';

    protected $fillable = ['tipo_dte', 'regimen', 'monto_gravable', 'monto_iva', 'total', 'nit_receptor', 'nombre_receptor'];

    protected function casts(): array
    {
        return [
            'tipo_dte' => TipoDte::class,
            'estado' => EstadoDocumentoFiscal::class,
            'regimen' => RegimenFiscal::class,
            'principal' => 'integer',
            'numero' => 'integer',
            'intentos' => 'integer',
            'monto_gravable' => 'decimal:2',
            'monto_iva' => 'decimal:2',
            'total' => 'decimal:2',
            'fecha_certificacion' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'documento_origen_id');
    }

    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(Devolucion::class);
    }

    public function certificado(): bool
    {
        return $this->estado === EstadoDocumentoFiscal::Certificado;
    }

    /** Serie de la SAT: los primeros ocho caracteres del número de autorización. */
    public function serieSat(): ?string
    {
        return $this->uuid_autorizacion === null ? null : self::serieDeAutorizacion($this->uuid_autorizacion);
    }

    /** Número de la SAT: los caracteres 9 a 16 del número de autorización (sin guiones), en decimal. */
    public function numeroSat(): ?string
    {
        return $this->uuid_autorizacion === null ? null : self::numeroDeAutorizacion($this->uuid_autorizacion);
    }

    public static function serieDeAutorizacion(string $uuid): string
    {
        return substr($uuid, 0, 8);
    }

    public static function numeroDeAutorizacion(string $uuid): string
    {
        return (string) hexdec(substr(str_replace('-', '', $uuid), 8, 8));
    }
}
