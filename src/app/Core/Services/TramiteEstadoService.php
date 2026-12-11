<?php

namespace App\Core\Services;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Permiso;
use App\Core\Events\TramiteCambioEstado;
use App\Core\Exceptions\TransicionInvalidaException;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Models\TramiteHistorial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Única puerta para crear trámites y cambiar su estado (S1-03, regla 4 del prompt maestro).
 * Cada operación: valida transición y permiso, escribe historial y dispara el evento,
 * todo en una sola transacción.
 */
class TramiteEstadoService
{
    public function __construct(private readonly FolioService $folios) {}

    /**
     * Crea el trámite en estado «recibido» con su folio. Lo usa M1 (Solicitudes).
     *
     * @param  array<string, mixed>  $datos
     */
    public function iniciar(TipoTramite $tipo, User $solicitante, array $datos = [], ?string $periodo = null): Tramite
    {
        if (! $solicitante->can(Permiso::TramitesCrear->value)) {
            throw new AuthorizationException('No tienes permiso para crear trámites.');
        }

        return DB::transaction(function () use ($tipo, $solicitante, $datos, $periodo): Tramite {
            $tramite = new Tramite([
                'tipo_tramite_id' => $tipo->id,
                'solicitante_id' => $solicitante->id,
                'periodo' => $periodo,
                'datos' => $datos,
            ]);
            $tramite->folio = $this->folios->siguiente();
            $tramite->estado = EstadoTramite::Recibido;
            $tramite->vence_el = $this->vencimiento($tipo, EstadoTramite::Recibido);
            $tramite->save();

            $this->registrar($tramite, null, EstadoTramite::Recibido, $solicitante, null);

            return $tramite;
        });
    }

    /**
     * Cambia el estado de un trámite existente.
     *
     * @param  string|null  $motivo  Obligatorio al rechazar y al pedir información (qué falta).
     *
     * @throws TransicionInvalidaException
     * @throws AuthorizationException
     */
    public function cambiar(Tramite $tramite, EstadoTramite $destino, User $por, ?string $motivo = null): Tramite
    {
        $motivo = $motivo !== null ? trim($motivo) : null;

        if ($destino->requiereMotivo() && ($motivo === null || $motivo === '')) {
            throw TransicionInvalidaException::faltaMotivo($destino);
        }

        return DB::transaction(function () use ($tramite, $destino, $por, $motivo): Tramite {
            // Releer con bloqueo: si dos personas actúan a la vez, la segunda ve el estado ya cambiado.
            /** @var Tramite $actual */
            $actual = Tramite::query()->whereKey($tramite->getKey())->lockForUpdate()->firstOrFail();
            $origen = $actual->estado;

            $permiso = $origen->permisoPara($destino);
            if ($permiso === null) {
                throw TransicionInvalidaException::entre($origen, $destino);
            }

            $this->autorizar($por, $permiso, $actual, $destino);

            Tramite::conCambioDeEstadoAutorizado(function () use ($actual, $destino): void {
                $actual->estado = $destino;
                $actual->vence_el = $this->vencimiento($actual->tipo()->firstOrFail(), $destino);
                $actual->save();
            });

            $this->registrar($actual, $origen, $destino, $por, $motivo);

            $tramite->setRawAttributes($actual->getAttributes(), true);

            return $tramite;
        });
    }

    /**
     * Fecha límite de la etapa: Servicios Escolares atiende (recibido, en revisión) y el solicitante
     * responde (espera de información) dentro de los días hábiles del tipo de trámite.
     */
    private function vencimiento(TipoTramite $tipo, EstadoTramite $estado): ?Carbon
    {
        $conPlazo = [EstadoTramite::Recibido, EstadoTramite::EnRevision, EstadoTramite::EsperaInformacion];
        if ($tipo->dias_atencion === null || ! in_array($estado, $conPlazo, true)) {
            return null;
        }

        return Carbon::parse(DiasHabiles::sumar(now(config('escolares.zona_horaria')), (int) $tipo->dias_atencion)->toDateString());
    }

    private function autorizar(User $usuario, Permiso $permiso, Tramite $tramite, EstadoTramite $destino): void
    {
        if (! $usuario->can($permiso->value)) {
            throw new AuthorizationException("No tienes permiso para pasar trámites a «{$destino->etiqueta()}».");
        }

        // Completar información es acción del solicitante sobre SU trámite.
        if ($permiso === Permiso::TramitesCompletarInformacion && $tramite->solicitante_id !== $usuario->id) {
            throw new AuthorizationException('Solo quien hizo la solicitud puede completar la información.');
        }
    }

    private function registrar(Tramite $tramite, ?EstadoTramite $de, EstadoTramite $a, User $por, ?string $motivo): void
    {
        TramiteHistorial::create([
            'tramite_id' => $tramite->id,
            'estado_anterior' => $de,
            'estado_nuevo' => $a,
            'usuario_id' => $por->id,
            'motivo' => $motivo,
        ]);

        TramiteCambioEstado::dispatch($tramite->id, $tramite->folio, $de, $a, $por->id, $motivo);
    }
}
