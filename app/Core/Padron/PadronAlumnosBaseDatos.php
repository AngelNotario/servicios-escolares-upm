<?php

namespace App\Core\Padron;

use App\Core\Contracts\PadronAlumnosContract;
use App\Core\Dto\AlumnoPadron;
use App\Core\Enums\EstatusAcademico;
use Illuminate\Database\ConnectionInterface;
use RuntimeException;

/**
 * Padrón real por la conexión de solo lectura «padron» (S2-06).
 *
 * TODO(levantamiento P9): falta conocer tablas/vistas y columnas del padrón. Hasta entonces
 * cada método falla de forma explícita en lugar de inventar consultas.
 * Mantener PADRON_DRIVER=fake hasta tener la estructura.
 */
class PadronAlumnosBaseDatos implements PadronAlumnosContract
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function alumnoPorMatricula(string $matricula): ?AlumnoPadron
    {
        throw $this->pendiente();
    }

    public function calificaciones(string $matricula, string $periodo): array
    {
        throw $this->pendiente();
    }

    public function estatusAcademico(string $matricula, string $periodo): EstatusAcademico
    {
        throw $this->pendiente();
    }

    public function conexion(): ConnectionInterface
    {
        return $this->db;
    }

    private function pendiente(): RuntimeException
    {
        return new RuntimeException('Padrón real pendiente: falta la estructura de tablas (S2-06 / P9). Usa PADRON_DRIVER=fake.');
    }
}
