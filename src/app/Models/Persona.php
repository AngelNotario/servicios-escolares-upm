<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Persona: identidad común a aspirantes, alumnos y personal (tabla `personas`).
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $curp
 * @property string $nombres
 * @property string $primer_apellido
 * @property string|null $segundo_apellido
 * @property Carbon|null $fecha_nacimiento
 * @property string|null $sexo
 * @property string|null $municipio_residencia
 * @property string|null $entidad_residencia
 * @property string|null $domicilio
 * @property string|null $codigo_postal
 * @property string|null $correo
 * @property string|null $telefono
 */
class Persona extends Model
{
    use HasUuids;

    protected $table = 'personas';

    protected $fillable = [
        'curp', 'nombres', 'primer_apellido', 'segundo_apellido', 'fecha_nacimiento', 'sexo',
        'municipio_residencia', 'entidad_residencia', 'domicilio', 'codigo_postal', 'correo', 'telefono',
    ];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function nombreCompleto(): string
    {
        return trim("{$this->nombres} {$this->primer_apellido} {$this->segundo_apellido}");
    }

    /**
     * @return HasMany<Preregistro, $this>
     */
    public function preregistros(): HasMany
    {
        return $this->hasMany(Preregistro::class);
    }

    /**
     * @return HasMany<Documento, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    /**
     * @return HasOne<Alumno, $this>
     */
    public function alumno(): HasOne
    {
        return $this->hasOne(Alumno::class);
    }
}
