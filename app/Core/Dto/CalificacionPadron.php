<?php

namespace App\Core\Dto;

/**
 * TODO(levantamiento P9/P10): confirmar escala, tipo de evaluación (ordinario/extraordinario) y campos.
 */
final readonly class CalificacionPadron
{
    public function __construct(
        public string $claveMateria,
        public string $materia,
        public ?float $calificacion,
        public bool $acreditada,
    ) {}
}
