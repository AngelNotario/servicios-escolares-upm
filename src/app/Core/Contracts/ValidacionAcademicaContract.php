<?php

namespace App\Core\Contracts;

use App\Core\Dto\ResultadoValidacion;
use App\Core\Models\Tramite;

/**
 * M2 · Validación académica (S1-06). Implementación prevista en Sprint 3:
 * App\Modules\ValidacionAcademica\Services\ValidacionAcademicaService.
 */
interface ValidacionAcademicaContract
{
    /** Ejecuta las reglas activas del eje del trámite, guarda cada resultado y devuelve el resumen. */
    public function evaluar(Tramite $tramite): ResultadoValidacion;
}
