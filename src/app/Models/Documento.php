<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Documento entregado por una persona (archivo en disco privado, nunca en public/).
 *
 * @property int $id
 * @property string $uuid
 * @property int $persona_id
 * @property int $tipo_documento_id
 * @property string $origen_tipo
 * @property int $origen_id
 * @property string $ruta
 * @property string $mime
 * @property int $tamano
 * @property string $sha256
 * @property string $estado
 * @property int|null $subido_por
 * @property Carbon $created_at
 * @property-read Persona $persona
 * @property-read TipoDocumento $tipo
 * @property-read VerificacionDocumento|null $ultimaVerificacion
 */
class Documento extends Model
{
    use HasUuids;

    public const ESTADOS = [
        'pendiente' => ['Pendiente de revisión', 'secondary'],
        'valido' => ['Validado', 'success'],
        'rechazado' => ['Con observaciones', 'danger'],
    ];

    protected $table = 'documentos';

    protected $fillable = [
        'persona_id', 'tipo_documento_id', 'origen_tipo', 'origen_id', 'ruta', 'mime', 'tamano', 'sha256', 'estado', 'subido_por',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado][0] ?? $this->estado;
    }

    public function colorEstado(): string
    {
        return self::ESTADOS[$this->estado][1] ?? 'secondary';
    }

    /**
     * @return BelongsTo<Persona, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    /**
     * @return BelongsTo<TipoDocumento, $this>
     */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id');
    }

    /**
     * @return HasMany<VerificacionDocumento, $this>
     */
    public function verificaciones(): HasMany
    {
        return $this->hasMany(VerificacionDocumento::class);
    }

    /**
     * @return HasOne<VerificacionDocumento, $this>
     */
    public function ultimaVerificacion(): HasOne
    {
        return $this->hasOne(VerificacionDocumento::class)->latestOfMany();
    }
}
