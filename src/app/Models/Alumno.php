<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alumno inscrito (tabla `alumnos`). Aquí solo se lee; el registro lo crean los procesos de ingreso.
 *
 * @property int $id
 * @property int $persona_id
 * @property string $matricula
 * @property int $cuatrimestre_actual
 * @property string $estatus
 * @property string $situacion_academica
 * @property-read Carrera $carrera
 * @property-read Modalidad $modalidad
 */
class Alumno extends Model
{
    protected $table = 'alumnos';

    protected $guarded = ['id'];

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
