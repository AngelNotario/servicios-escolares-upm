<?php

namespace App\Core\Dto;

use DateTimeImmutable;

final readonly class DocumentoEmitidoDto
{
    public function __construct(
        public string $codigoVerificacion,
        public string $folioTramite,
        public string $tipo,
        public string $sha256,
        public DateTimeImmutable $emitidoEn,
        public bool $revocado,
        public string $urlVerificacion,
    ) {}
}
