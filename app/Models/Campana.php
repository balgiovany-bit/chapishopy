<?php

namespace App\Models;

use App\Enums\EstadoCampana;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Correo de promociones que escribe la tienda para sus compradores (ServicioCampanas). */
class Campana extends Model
{
    use PerteneceATienda, SoftDeletes;

    protected $table = 'campanas';

    protected $fillable = ['asunto', 'titulo', 'mensaje', 'boton_texto', 'boton_destino', 'categoria_id'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCampana::class,
            'enviada_at' => 'datetime',
            'terminada_at' => 'datetime',
        ];
    }

    public function envios(): HasMany
    {
        return $this->hasMany(CampanaEnvio::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creada_por');
    }

    public function editable(): bool
    {
        return $this->estado === EstadoCampana::Borrador;
    }

    /** @return list<string> Párrafos del mensaje, separados por renglones en blanco. Se imprimen escapados. */
    public function parrafos(): array
    {
        $parrafos = preg_split('/\R{2,}/', trim((string) $this->mensaje)) ?: [];

        return array_values(array_filter(array_map('trim', $parrafos), fn (string $parrafo) => $parrafo !== ''));
    }
}
