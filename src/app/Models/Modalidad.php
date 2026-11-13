<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $clave
 * @property string $nombre
 */
class Modalidad extends Model
{
    protected $table = 'modalidades';

    protected $fillable = ['clave', 'nombre', 'requiere_sede_externa'];
}
