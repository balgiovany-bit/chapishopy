<?php

namespace App\Models;

use App\Enums\RolPlataforma;
use App\Models\Concerns\TieneDosFactores;
use App\Notifications\EnlaceContrasenaPlataforma;
use Database\Factories\AdministradorPlataformaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Miembro del equipo del SaaS (guard "plataforma"). No tiene tienda_id: para
 * operar sobre una tienda debe impersonar, con motivo y caducidad. Lo que puede
 * hacer lo decide su rol (RolPlataforma); el rol no está en $fillable.
 */
class AdministradorPlataforma extends Authenticatable
{
    /** @use HasFactory<AdministradorPlataformaFactory> */
    use HasFactory, Notifiable, TieneDosFactores;

    protected $table = 'administradores_plataforma';

    protected $fillable = ['nombre', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = [
        'activo' => true,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'rol' => RolPlataforma::class,
            'ultimo_acceso_at' => 'datetime',
        ];
    }

    public function impersonaciones(): HasMany
    {
        return $this->hasMany(Impersonacion::class, 'administrador_id');
    }

    /** Avisos de la campanita, en la tabla notificaciones. */
    public function notifications(): MorphMany
    {
        return $this->morphMany(Notificacion::class, 'notifiable')->latest();
    }

    /** Historial de inicios de sesión de la plataforma (sesiones_acceso, guard plataforma). */
    public function sesionesAcceso(): HasMany
    {
        return $this->hasMany(SesionAcceso::class, 'usuario_id')->where('guard', 'plataforma');
    }

    public function puede(string $permiso): bool
    {
        return $this->activo && $this->rol instanceof RolPlataforma && $this->rol->puede($permiso);
    }

    public function exigeDosFactores(): bool
    {
        return true;
    }

    /**
     * Llave del enlace de restablecimiento en password_reset_tokens. Lleva un
     * prefijo para no chocar con la cuenta del panel que use el mismo correo.
     */
    public function getEmailForPasswordReset(): string
    {
        return 'plataforma:'.$this->email;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new EnlaceContrasenaPlataforma($token));
    }
}
