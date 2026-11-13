<?php

namespace App\Core\Contracts;

use App\Core\Dto\AlumnoPadron;
use App\Core\Dto\CalificacionPadron;
use App\Core\Enums\EstatusAcademico;

/**
 * Acceso de SOLO LECTURA al padrón institucional de alumnos (S2-06, docs/07-contrato-modulos.md).
 * Implementaciones: FakePadronAlumnos (datos ficticios) y PadronAlumnosBaseDatos (conexión «padron»).
 */
interface PadronAlumnosContract
{
    public function alumnoPorMatricula(string $matricula): ?AlumnoPadron;

    /**
     * @return list<CalificacionPadron>
     */
    public function calificaciones(string $matricula, string $periodo): array;

    /**
     * TODO(levantamiento P10): el criterio de promovido / no promovido aún no está acordado.
     */
    public function estatusAcademico(string $matricula, string $periodo): EstatusAcademico;
}
