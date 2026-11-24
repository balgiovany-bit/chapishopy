<?php

namespace App\Models;

use App\Enums\RolUsuario;
use App\Models\Concerns\TieneDosFactores;
use App\Notifications\EnlaceDefinirContrasena;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Dueño o empleado de un comercio (guard "web").
 *
 * Es la fuente de la tienda activa del panel, por eso no lleva el ámbito
 * global: se necesita cargarlo para saber qué tienda es. Su aislamiento lo dan
 * la relación Tienda::usuarios() en las consultas y UserPolicy en cada acceso.
 * tienda_id y rol no son asignables masivamente.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TieneDosFactores;

    protected $fillable = ['nombre', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = [
        'rol' => 'EMPLEADO',
        'activo' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'activo' => 'boolean',
            'ultimo_acceso_en' => 'datetime',
        ];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    public function esDueno(): bool
    {
        return $this->rol === RolUsuario::Dueno;
    }

    public function exigeDosFactores(): bool
    {
        return $this->esDueno();
    }

    public function perteneceA(Tienda|int $tienda): bool
    {
        $id = $tienda instanceof Tienda ? $tienda->getKey() : $tienda;

        return (int) $this->tienda_id === (int) $id;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new EnlaceDefinirContrasena($token));
    }
}
