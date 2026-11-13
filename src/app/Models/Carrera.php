<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $clave
 * @property string $nombre
 * @property bool $activa
 */
class Carrera extends Model
{
    protected $table = 'carreras';

    protected $fillable = ['clave', 'nombre', 'nivel', 'activa'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    /**
     * @return BelongsToMany<Modalidad, $this>
     */
    public function modalidades(): BelongsToMany
    {
        return $this->belongsToMany(Modalidad::class, 'carrera_modalidad');
    }
}
