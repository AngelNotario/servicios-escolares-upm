<?php

namespace App\Core\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Plazos en días hábiles (lunes a viernes). Servicios Escolares atiende cada trámite en 1 a 3 días
 * hábiles según su tipo (11/12/2026). Los días inhábiles del calendario escolar (vacaciones, festivos)
 * aún no están en un catálogo; cuando se tengan, se descuentan aquí.
 */
class DiasHabiles
{
    public static function sumar(DateTimeInterface $desde, int $dias): CarbonImmutable
    {
        $fecha = CarbonImmutable::instance($desde)->startOfDay();
        while ($dias > 0) {
            $fecha = $fecha->addDay();
            if (! $fecha->isWeekend()) {
                $dias--;
            }
        }

        return $fecha;
    }
}
