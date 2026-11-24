<?php

namespace App\Models;

use App\Enums\EstadoTienda;
use App\Enums\RolUsuario;
use Database\Factories\TiendaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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

    protected $fillable = ['nombre', 'slug', 'correo_contacto', 'telefono'];

    protected $attributes = [
        'estado' => 'ACTIVA',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoTienda::class,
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

    public function estaActiva(): bool
    {
        return $this->estado === EstadoTienda::Activa;
    }
}
