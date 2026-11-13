<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro de solo inserción de cada revisión de un documento.
 *
 * @property int $id
 * @property int $documento_id
 * @property string $metodo
 * @property string $resultado
 * @property array<string, mixed>|null $detalle
 * @property int $verificado_por
 * @property Carbon $created_at
 * @property-read User $verificador
 */
class VerificacionDocumento extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'verificaciones_documento';

    protected $fillable = ['documento_id', 'metodo', 'resultado', 'detalle', 'verificado_por'];

    protected function casts(): array
    {
        return ['detalle' => 'array'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }
}
