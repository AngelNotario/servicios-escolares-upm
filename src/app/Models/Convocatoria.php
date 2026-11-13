<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Convocatoria de ingreso de un periodo.
 *
 * @property int $id
 * @property int $periodo_id
 * @property string $nombre
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 * @property bool $activa
 * @property-read Periodo $periodo
 */
class Convocatoria extends Model
{
    protected $table = 'convocatorias';

    protected $fillable = ['periodo_id', 'nombre', 'fecha_inicio', 'fecha_fin', 'activa'];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date', 'fecha_fin' => 'date', 'activa' => 'boolean'];
    }

    /**
     * Convocatoria activa cuyo plazo incluye hoy (hora de Ciudad de México).
     */
    public static function abierta(): ?self
    {
        $hoy = now(config('escolares.zona_horaria'))->toDateString();

        return static::query()
            ->where('activa', true)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_fin', '>=', $hoy)
            ->orderBy('fecha_fin')
            ->first();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activa', true);
    }

    /**
     * @return BelongsTo<Periodo, $this>
     */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    /**
     * Documentos que pide la convocatoria (pivote con obligatorio y a quién aplica).
     *
     * @return BelongsToMany<TipoDocumento, $this>
     */
    public function tiposDocumento(): BelongsToMany
    {
        return $this->belongsToMany(TipoDocumento::class, 'convocatoria_documentos')
            ->withPivot(['obligatorio', 'aplica_a']);
    }
}
