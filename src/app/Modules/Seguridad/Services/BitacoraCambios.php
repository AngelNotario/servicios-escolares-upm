<?php

namespace App\Modules\Seguridad\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Bitácora de cambios (doc 14): quién cambió qué, cuándo, desde qué IP y con qué valores.
 * Tabla `bitacora_cambios`, particionada por mes y de solo inserción.
 * Se llama dentro de la misma transacción que el cambio, para que no quede uno sin el otro.
 */
class BitacoraCambios
{
    /**
     * @param  'crear'|'actualizar'|'eliminar'  $operacion
     * @param  array<string, mixed>  $cambios  Normalmente ['anterior' => …, 'nuevo' => …].
     */
    public function registrar(string $entidad, ?int $entidadId, string $operacion, array $cambios, ?User $usuario, ?string $ip, ?string $motivo = null): void
    {
        DB::table('bitacora_cambios')->insert([
            'usuario_id' => $usuario?->id,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'operacion' => $operacion,
            'cambios' => json_encode($cambios, JSON_UNESCAPED_UNICODE),
            'motivo' => $motivo,
            'ip' => $ip,
            'created_at' => now(),
        ]);
    }
}
