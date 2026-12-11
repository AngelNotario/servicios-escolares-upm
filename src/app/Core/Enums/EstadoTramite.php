<?php

namespace App\Core\Enums;

/**
 * Los 7 estados del trámite acordados en la reunión (S1-03, docs/05-tramite-estados-y-folio.md).
 *
 * recibido → en_revision ⇄ espera_informacion
 *            en_revision → listo_para_entrega → entregado
 * recibido | en_revision → rechazado
 * recibido | en_revision | espera_informacion → cancelado   (provisional, P17)
 *
 * Finales: entregado, rechazado, cancelado.
 */
enum EstadoTramite: string
{
    case Recibido = 'recibido';
    case EnRevision = 'en_revision';
    case EsperaInformacion = 'espera_informacion';
    case ListoParaEntrega = 'listo_para_entrega';
    case Entregado = 'entregado';
    case Rechazado = 'rechazado';
    case Cancelado = 'cancelado';

    /**
     * Destinos permitidos desde este estado y el permiso que exige cada transición.
     * El permiso depende del par origen → destino: a «en revisión» se llega cuando control
     * escolar toma el trámite o cuando el alumno completa la información pedida.
     *
     * @return list<array{0: self, 1: Permiso}>
     */
    private function reglas(): array
    {
        return match ($this) {
            self::Recibido => [
                [self::EnRevision, Permiso::TramitesTomarRevision],
                [self::Rechazado, Permiso::TramitesValidar],
                ...self::cancelacion(),
            ],
            self::EnRevision => [
                [self::EsperaInformacion, Permiso::TramitesPedirInformacion],
                [self::ListoParaEntrega, Permiso::TramitesValidar],
                [self::Rechazado, Permiso::TramitesValidar],
                ...self::cancelacion(),
            ],
            self::EsperaInformacion => [
                [self::EnRevision, Permiso::TramitesCompletarInformacion],
                ...self::cancelacion(),
            ],
            self::ListoParaEntrega => [
                [self::Entregado, Permiso::TramitesEntregar],
            ],
            self::Entregado, self::Rechazado, self::Cancelado => [],
        };
    }

    /**
     * TODO(levantamiento P17): quién cancela y desde qué estados se confirma en la entrevista S1-10.
     * Supuesto: desde recibido, en revisión y espera de información (antes de emitir documento),
     * solo personal con «tramites.cancelar» (hoy control escolar). Para cambiarlo, editar solo aquí
     * y en Rol::permisos().
     *
     * @return list<array{0: self, 1: Permiso}>
     */
    private static function cancelacion(): array
    {
        return [[self::Cancelado, Permiso::TramitesCancelar]];
    }

    /**
     * @return list<self>
     */
    public function transicionesPermitidas(): array
    {
        return array_map(fn (array $regla) => $regla[0], $this->reglas());
    }

    public function puedeIrA(self $destino): bool
    {
        return $this->permisoPara($destino) !== null;
    }

    /** Permiso que exige ir de este estado a $destino; null si la transición no existe. */
    public function permisoPara(self $destino): ?Permiso
    {
        foreach ($this->reglas() as [$estado, $permiso]) {
            if ($estado === $destino) {
                return $permiso;
            }
        }

        return null;
    }

    public function esFinal(): bool
    {
        return $this->reglas() === [];
    }

    /**
     * Rechazar exige el motivo; pedir información exige decir qué falta (el alumno lo necesita
     * para completar). Cancelar no lo exige por ahora (P17).
     */
    public function requiereMotivo(): bool
    {
        // Cancelar cualquier trámite pide motivo (Servicios Escolares, 11/12/2026).
        return $this === self::Rechazado || $this === self::EsperaInformacion || $this === self::Cancelado;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::EnRevision => 'En revisión',
            self::EsperaInformacion => 'Espera de información',
            self::ListoParaEntrega => 'Listo para entrega',
            self::Entregado => 'Entregado',
            self::Rechazado => 'Rechazado',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Clase de color de Bootstrap para el badge. */
    public function color(): string
    {
        return match ($this) {
            self::Recibido => 'secondary',
            self::EnRevision => 'primary',
            self::EsperaInformacion => 'warning',
            self::ListoParaEntrega => 'info',
            self::Entregado => 'success',
            self::Rechazado => 'danger',
            self::Cancelado => 'dark',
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
