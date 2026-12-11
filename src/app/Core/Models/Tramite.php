<?php

namespace App\Core\Models;

use App\Core\Enums\EstadoTramite;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Trámite. El folio y el estado los asigna exclusivamente App\Core\Services\TramiteEstadoService.
 *
 * @property int $id
 * @property string $uuid
 * @property string $folio
 * @property int $tipo_tramite_id
 * @property int $solicitante_id
 * @property EstadoTramite $estado
 * @property string|null $periodo
 * @property array<string, mixed>|null $datos
 * @property string $canal en_linea | presencial
 * @property Carbon|null $vence_el
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Tramite extends Model
{
    use HasUuids;

    protected $table = 'tramites';

    /** folio, estado y uuid NO son asignables en masa. */
    protected $fillable = ['tipo_tramite_id', 'solicitante_id', 'periodo', 'datos'];

    private static bool $cambioDeEstadoAutorizado = false;

    protected function casts(): array
    {
        return [
            'estado' => EstadoTramite::class,
            'datos' => 'array',
            'vence_el' => 'date',
        ];
    }

    /** La PK sigue siendo bigint; el uuid es un identificador público aparte. */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::updating(function (Tramite $tramite): void {
            if ($tramite->isDirty('estado') && ! self::$cambioDeEstadoAutorizado) {
                throw new LogicException('El estado de un trámite solo se cambia con TramiteEstadoService.');
            }
            if ($tramite->isDirty('folio')) {
                throw new LogicException('El folio de un trámite no se puede modificar.');
            }
        });
    }

    /**
     * Uso interno de TramiteEstadoService.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function conCambioDeEstadoAutorizado(Closure $callback): mixed
    {
        self::$cambioDeEstadoAutorizado = true;
        try {
            return $callback();
        } finally {
            self::$cambioDeEstadoAutorizado = false;
        }
    }

    /**
     * @return BelongsTo<TipoTramite, $this>
     */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoTramite::class, 'tipo_tramite_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    /** El plazo de la etapa actual (días hábiles) ya pasó. */
    public function vencido(): bool
    {
        return $this->vence_el !== null && $this->vence_el->lt(now(config('escolares.zona_horaria'))->startOfDay());
    }

    /**
     * @return HasMany<TramiteHistorial, $this>
     */
    public function historial(): HasMany
    {
        return $this->hasMany(TramiteHistorial::class)->orderBy('created_at')->orderBy('id');
    }
}
