<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Comprador (guard "cliente"). Una cuenta por tienda: el ámbito viene de la
 * tienda resuelta por la URL, así que el guard solo encuentra clientes de ella.
 *
 * Una cuenta cerrada queda con borrado lógico y sin datos personales
 * (ServicioPerfilCliente::cerrarCuenta). Sus pedidos, reseñas y envíos la
 * siguen viendo (withTrashed en sus relaciones): figura como «Cuenta cerrada».
 */
class Cliente extends Authenticatable
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory, PerteneceATienda, SoftDeletes;

    protected $table = 'clientes';

    protected $fillable = ['nombre', 'email', 'password', 'telefono', 'nit', 'acepta_marketing'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'acepta_marketing' => 'boolean',
        ];
    }

    /**
     * A quién se le pueden mandar promociones: las aceptó y confirmó que el
     * correo es suyo (uno sin confirmar podría ser de otra persona).
     */
    public function scopeAceptanPromociones(Builder $consulta): Builder
    {
        return $consulta->where('acepta_marketing', true)->whereNotNull('email_verified_at');
    }

    public function direcciones(): HasMany
    {
        return $this->hasMany(DireccionCliente::class);
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class);
    }
}
