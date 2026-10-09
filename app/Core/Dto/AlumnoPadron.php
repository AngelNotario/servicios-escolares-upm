<?php

namespace App\Core\Dto;

/**
 * Datos MÍNIMOS de un alumno leídos del padrón. No agregar campos sin necesidad (protección de datos).
 * TODO(levantamiento P9): ajustar a la estructura real del padrón.
 */
final readonly class AlumnoPadron
{
    public function __construct(
        public string $matricula,
        public string $nombreCompleto,
        public string $carrera,
        public int $cuatrimestre,
        public ?string $curp = null,
    ) {}
}
