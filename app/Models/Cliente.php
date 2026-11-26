<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Comprador (guard "cliente"). Una cuenta por tienda: el ámbito viene de la
 * tienda resuelta por la URL, así que el guard solo encuentra clientes de ella.
 */
class Cliente extends Authenticatable
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory, PerteneceATienda;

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
