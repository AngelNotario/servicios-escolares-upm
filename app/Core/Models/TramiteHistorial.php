<?php

namespace App\Core\Models;

use App\Core\Enums\EstadoTramite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Bitácora de cambios de estado. Solo se inserta: nunca se edita ni se borra.
 *
 * @property int $id
 * @property int $tramite_id
 * @property EstadoTramite|null $estado_anterior
 * @property EstadoTramite $estado_nuevo
 * @property int $usuario_id
 * @property string|null $motivo
 * @property Carbon $created_at
 */
class TramiteHistorial extends Model
{
    protected $table = 'tramite_historial';

    public const UPDATED_AT = null;

    protected $fillable = ['tramite_id', 'estado_anterior', 'estado_nuevo', 'usuario_id', 'motivo'];

    protected function casts(): array
    {
        return [
            'estado_anterior' => EstadoTramite::class,
            'estado_nuevo' => EstadoTramite::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El historial de trámites no se modifica.'));
        static::deleting(fn () => throw new LogicException('El historial de trámites no se borra.'));
    }

    /**
     * @return BelongsTo<Tramite, $this>
     */
    public function tramite(): BelongsTo
    {
        return $this->belongsTo(Tramite::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
