<?php

namespace App\Models;

use App\Enums\EstadoTienda;
use App\Enums\RegimenFiscal;
use App\Enums\RolUsuario;
use App\Enums\RubroTienda;
use Database\Factories\TiendaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * La raíz del aislamiento: no lleva el trait de ámbito porque es el ámbito.
 * Desde el panel nunca se busca una tienda por id de la petición; se usa la del
 * contexto, que sale del usuario autenticado.
 */
class Tienda extends Model
{
    /** @use HasFactory<TiendaFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tiendas';

    protected $fillable = [
        'nombre', 'descripcion', 'rubro', 'slug', 'nit', 'regimen_fiscal', 'codigo_establecimiento', 'telefono', 'email', 'direccion',
        'departamento_id', 'municipio_id', 'latitud', 'longitud',
    ];

    protected $attributes = [
        'estado' => 'borrador',
        'regimen_fiscal' => 'general',
        'codigo_establecimiento' => 1,
        'moneda' => 'GTQ',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoTienda::class,
            'regimen_fiscal' => RegimenFiscal::class,
            'rubro' => RubroTienda::class,
            'codigo_establecimiento' => 'integer',
        ];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function dueno(): HasOne
    {
        return $this->hasOne(User::class)->where('rol', RolUsuario::Dueno)->oldest('id');
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    public function suscripcionVigente(): HasOne
    {
        return $this->hasOne(Suscripcion::class)->latestOfMany();
    }

    public function impersonaciones(): HasMany
    {
        return $this->hasMany(Impersonacion::class);
    }

    /** Solicitudes de soporte y quejas de esta tienda: la única puerta de la tienda a ellas. */
    public function solicitudesSoporte(): HasMany
    {
        return $this->hasMany(SolicitudSoporte::class);
    }

    /** Uno a uno. Lleva ámbito de tienda: se carga con el contexto ya fijado. */
    public function apariencia(): HasOne
    {
        return $this->hasOne(TiendaApariencia::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function estaSuspendida(): bool
    {
        return $this->estado === EstadoTienda::Suspendida;
    }

    public function esPublica(): bool
    {
        return $this->estado === EstadoTienda::Activa;
    }
}
