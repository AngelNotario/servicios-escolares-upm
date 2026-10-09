<?php

namespace App\Core\Dto;

final readonly class ResultadoValidacion
{
    /**
     * @param  list<array{regla: string, motivo: string, obligatoria: bool}>  $fallas
     */
    public function __construct(
        public bool $cumple,
        public array $fallas = [],
    ) {}
}
