<?php

namespace App\Models;

use App\Enums\RolUsuario;
use App\Models\Concerns\TieneDosFactores;
use App\Notifications\EnlaceDefinirContrasena;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Dueño, administrador o empleado de un comercio (guard "web").
 *
 * Es la fuente de la tienda activa del panel, por eso no lleva el ámbito
 * global: se necesita cargarlo para saber qué tienda es. Su aislamiento lo dan
 * la relación Tienda::usuarios() en las consultas y UserPolicy en cada acceso.
 * tienda_id, rol e invitado_por no son asignables masivamente.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TieneDosFactores;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = [
        'rol' => 'empleado',
        'activo' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'activo' => 'boolean',
            'ultimo_acceso_at' => 'datetime',
            'invitacion_aceptada_at' => 'datetime',
            'contrasena_temporal_at' => 'datetime',
        ];
    }

    /**
     * Alias de solo lectura de "name" (columna de Laravel), para que las vistas
     * compartidas con AdministradorPlataforma usen la misma propiedad.
     */
    protected function nombre(): Attribute
    {
        return Attribute::get(fn () => $this->attributes['name'] ?? null);
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    /** Avisos de la campanita, en la tabla notificaciones. */
    public function notifications(): MorphMany
    {
        return $this->morphMany(Notificacion::class, 'notifiable')->latest();
    }

    /** Historial de inicios de sesión del panel (sesiones_acceso, guard web). */
    public function sesionesAcceso(): HasMany
    {
        return $this->hasMany(SesionAcceso::class, 'usuario_id')->where('guard', 'web');
    }

    public function invitadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitado_por');
    }

    public function esDueno(): bool
    {
        return $this->rol === RolUsuario::Dueno;
    }

    /** Dueño y administrador modifican el catálogo; el empleado lo consulta. */
    public function gestionaCatalogo(): bool
    {
        return in_array($this->rol, [RolUsuario::Dueno, RolUsuario::Administrador], true);
    }

    /** Tiene la contraseña que le puso soporte y aún no la cambia. */
    public function tieneContrasenaTemporal(): bool
    {
        return $this->contrasena_temporal_at !== null;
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
