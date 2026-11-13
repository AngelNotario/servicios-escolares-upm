<?php

namespace App\Core\Models;

use App\Core\Enums\EjeTramite;
use Database\Factories\TipoTramiteFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de trámites (S1-01). El contenido real sale del levantamiento con Servicios Escolares.
 *
 * @property int $id
 * @property string $clave
 * @property string $nombre
 * @property EjeTramite $eje
 * @property bool $activo
 * @property int|null $dias_atencion
 */
class TipoTramite extends Model
{
    /** @use HasFactory<TipoTramiteFactory> */
    use HasFactory;

    protected $table = 'tipos_tramite';

    protected $fillable = ['clave', 'nombre', 'eje', 'activo', 'dias_atencion'];

    protected function casts(): array
    {
        return [
            'eje' => EjeTramite::class,
            'activo' => 'boolean',
            'dias_atencion' => 'integer',
        ];
    }

    /**
     * @return HasMany<Tramite, $this>
     */
    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class);
    }

    protected static function newFactory(): Factory
    {
        return TipoTramiteFactory::new();
    }
}
