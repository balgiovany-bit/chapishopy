<?php

namespace App\Models;

use App\Models\Concerns\TieneDosFactores;
use Database\Factories\AdministradorPlataformaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Administrador del SaaS (guard "plataforma"). No tiene tienda_id: para operar
 * sobre una tienda debe impersonar, con motivo y caducidad.
 */
class AdministradorPlataforma extends Authenticatable
{
    /** @use HasFactory<AdministradorPlataformaFactory> */
    use HasFactory, TieneDosFactores;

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
            'ultimo_acceso_at' => 'datetime',
        ];
    }

    public function impersonaciones(): HasMany
    {
        return $this->hasMany(Impersonacion::class, 'administrador_id');
    }

    public function exigeDosFactores(): bool
    {
        return true;
    }
}
