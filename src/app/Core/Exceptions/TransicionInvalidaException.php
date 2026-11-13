<?php

namespace App\Core\Exceptions;

use App\Core\Enums\EstadoTramite;
use DomainException;

class TransicionInvalidaException extends DomainException
{
    public static function entre(EstadoTramite $de, EstadoTramite $a): self
    {
        return new self("No se puede pasar un trámite de «{$de->etiqueta()}» a «{$a->etiqueta()}».");
    }

    public static function faltaMotivo(EstadoTramite $a): self
    {
        return new self("Para pasar un trámite a «{$a->etiqueta()}» se requiere un motivo.");
    }
}
