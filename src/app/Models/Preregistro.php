<?php

namespace App\Models;

use App\Core\Models\Tramite;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pre-registro del aspirante (solicitud de ingreso). Su folio es el del trámite que lo acompaña.
 *
 * @property int $id
 * @property string $uuid
 * @property string $folio
 * @property int $persona_id
 * @property int $convocatoria_id
 * @property int $carrera_id
 * @property int $modalidad_id
 * @property string|null $bachillerato_escuela
 * @property string|null $bachillerato_promedio
 * @property string $estado
 * @property Carbon|null $enviado_at
 * @property-read Persona $persona
 * @property-read Convocatoria $convocatoria
 * @property-read Carrera $carrera
 * @property-read Modalidad $modalidad
 */
class Preregistro extends Model
{
    use HasUuids;

    public const ESTADOS = [
        'borrador' => 'Borrador',
        'enviado' => 'Enviado',
        'en_revision' => 'En revisión',
        'aceptado' => 'Aceptado',
        'rechazado' => 'Rechazado',
        'cancelado' => 'Cancelado',
    ];

    protected $table = 'preregistros';

    protected $fillable = [
        'folio', 'persona_id', 'convocatoria_id', 'carrera_id', 'modalidad_id',
        'bachillerato_escuela', 'bachillerato_entidad', 'bachillerato_promedio', 'estado', 'enviado_at',
    ];

    protected function casts(): array
    {
        return ['enviado_at' => 'datetime', 'bachillerato_promedio' => 'decimal:2'];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** Trámite con el mismo folio (lo crea TramiteEstadoService al enviar la solicitud). */
    public function tramite(): ?Tramite
    {
        return Tramite::query()->where('folio', $this->folio)->first();
    }

    /**
     * @return BelongsTo<Persona, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    /**
     * @return BelongsTo<Convocatoria, $this>
     */
    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class);
    }

    /**
     * @return BelongsTo<Carrera, $this>
     */
    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    /**
     * @return BelongsTo<Modalidad, $this>
     */
    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(Modalidad::class);
    }
}
