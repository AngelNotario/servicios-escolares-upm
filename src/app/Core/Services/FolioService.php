<?php

namespace App\Core\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Folio del trámite: SE-AAAA-XXXX (S1-02, docs/05-tramite-estados-y-folio.md).
 *
 * Unicidad en concurrencia: el UPDATE ... RETURNING bloquea la fila del año hasta que
 * termina la transacción, así que dos solicitudes simultáneas nunca obtienen el mismo número.
 * Si se llama dentro de la transacción que crea el trámite y esta se revierte, el número
 * tampoco se consume (no quedan huecos).
 *
 * TODO(levantamiento): con más de 9 999 trámites en un año el consecutivo crece a 5 dígitos
 * (SE-2026-10000). Confirmar si es aceptable.
 */
class FolioService
{
    public function siguiente(?Carbon $fecha = null): string
    {
        $anio = ($fecha ?? Carbon::now())
            ->copy()
            ->setTimezone((string) config('escolares.zona_horaria'))
            ->year;

        return DB::transaction(function () use ($anio): string {
            DB::statement(
                'INSERT INTO folio_consecutivos (anio, ultimo) VALUES (?, 0) ON CONFLICT (anio) DO NOTHING',
                [$anio],
            );

            /** @var object{ultimo: int} $fila */
            $fila = DB::selectOne(
                'UPDATE folio_consecutivos SET ultimo = ultimo + 1 WHERE anio = ? RETURNING ultimo',
                [$anio],
            );

            return $this->formatear($anio, (int) $fila->ultimo);
        });
    }

    public function formatear(int $anio, int $consecutivo): string
    {
        $digitos = (int) config('escolares.folio.digitos', 4);

        return sprintf(
            '%s-%d-%s',
            config('escolares.folio.prefijo', 'SE'),
            $anio,
            str_pad((string) $consecutivo, $digitos, '0', STR_PAD_LEFT),
        );
    }

    public function esValido(string $folio): bool
    {
        $prefijo = preg_quote((string) config('escolares.folio.prefijo', 'SE'), '/');
        $digitos = (int) config('escolares.folio.digitos', 4);

        return (bool) preg_match("/^{$prefijo}-\\d{4}-\\d{{$digitos},}$/", $folio);
    }
}
