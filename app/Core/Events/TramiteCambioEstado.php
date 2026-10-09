<?php

namespace App\Core\Events;

use App\Core\Enums\EstadoTramite;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se dispara solo si la transacción del cambio de estado se confirma.
 * Escuchan: M3 (notificar al alumno), M4 (indicadores), correo institucional.
 */
class TramiteCambioEstado implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $tramiteId,
        public readonly string $folio,
        public readonly ?EstadoTramite $de,
        public readonly EstadoTramite $a,
        public readonly int $usuarioId,
        public readonly ?string $motivo,
    ) {}
}
