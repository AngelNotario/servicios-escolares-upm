<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $clave
 * @property string $nombre
 * @property string $verificacion_sugerida
 * @property bool $activo
 */
class TipoDocumento extends Model
{
    protected $table = 'tipos_documento';

    protected $fillable = ['clave', 'nombre', 'verificacion_sugerida', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
