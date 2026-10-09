<?php

namespace App\Core\Enums;

/**
 * Estados del trámite acordados en S1-03 (docs/05-tramite-estados-y-folio.md).
 *
 * recibido → en_revision → listo → entregado
 * recibido | en_revision → rechazado
 */
enum EstadoTramite: string
{
    case Recibido = 'recibido';
    case EnRevision = 'en_revision';
    case Listo = 'listo';
    case Entregado = 'entregado';
    case Rechazado = 'rechazado';

    /**
     * @return list<self>
     */
    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Recibido => [self::EnRevision, self::Rechazado],
            self::EnRevision => [self::Listo, self::Rechazado],
            self::Listo => [self::Entregado],
            self::Entregado, self::Rechazado => [],
        };
    }

    public function puedeIrA(self $destino): bool
    {
        return in_array($destino, $this->transicionesPermitidas(), true);
    }

    public function esFinal(): bool
    {
        return $this->transicionesPermitidas() === [];
    }

    /** Permiso que necesita el usuario para LLEVAR un trámite a este estado (doc 06). */
    public function permisoParaLlegar(): Permiso
    {
        return match ($this) {
            self::Recibido => Permiso::TramitesCrear,
            self::EnRevision => Permiso::TramitesTomarRevision,
            self::Listo, self::Rechazado => Permiso::TramitesValidar,
            self::Entregado => Permiso::TramitesEntregar,
        };
    }

    public function requiereMotivo(): bool
    {
        return $this === self::Rechazado;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::EnRevision => 'En revisión',
            self::Listo => 'Listo',
            self::Entregado => 'Entregado',
            self::Rechazado => 'Rechazado',
        };
    }

    /** Clase de color de Bootstrap para el badge. */
    public function color(): string
    {
        return match ($this) {
            self::Recibido => 'secondary',
            self::EnRevision => 'primary',
            self::Listo => 'info',
            self::Entregado => 'success',
            self::Rechazado => 'danger',
        };
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $e) => $e->value, self::cases());
    }
}
