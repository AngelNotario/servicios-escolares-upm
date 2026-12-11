<?php

namespace Tests\Feature\Core;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Events\TramiteCambioEstado;
use App\Core\Exceptions\TransicionInvalidaException;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use LogicException;
use Tests\TestCase;

class TramiteEstadoServiceTest extends TestCase
{
    use RefreshDatabase;

    private TramiteEstadoService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicio = app(TramiteEstadoService::class);
    }

    private function tramiteDe(User $alumno): Tramite
    {
        return $this->servicio->iniciar(TipoTramite::factory()->create(), $alumno);
    }

    private function tramiteRecibido(): Tramite
    {
        return $this->tramiteDe($this->usuarioCon(Rol::Alumno));
    }

    /**
     * @return list<string>
     */
    private function historial(Tramite $tramite): array
    {
        return $tramite->historial()->get()->map(fn ($h) => $h->estado_nuevo->value)->all();
    }

    public function test_iniciar_crea_tramite_recibido_con_folio_e_historial(): void
    {
        Event::fake([TramiteCambioEstado::class]);

        $tramite = $this->tramiteRecibido();

        $this->assertSame(EstadoTramite::Recibido, $tramite->estado);
        $this->assertMatchesRegularExpression('/^SE-\d{4}-\d{4,}$/', $tramite->folio);
        $this->assertNotEmpty($tramite->uuid);
        $this->assertDatabaseHas('tramite_historial', [
            'tramite_id' => $tramite->id,
            'estado_anterior' => null,
            'estado_nuevo' => 'recibido',
        ]);
        Event::assertDispatched(TramiteCambioEstado::class, fn ($e) => $e->a === EstadoTramite::Recibido && $e->de === null);
    }

    public function test_flujo_directo_hasta_entregado(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);

        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::ListoParaEntrega, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::Entregado, $control);

        $this->assertSame(EstadoTramite::Entregado, $tramite->fresh()?->estado);
        $this->assertSame(['recibido', 'en_revision', 'listo_para_entrega', 'entregado'], $this->historial($tramite));
    }

    public function test_ciclo_de_espera_de_informacion(): void
    {
        $alumno = $this->usuarioCon(Rol::Alumno);
        $tramite = $this->tramiteDe($alumno);
        $control = $this->usuarioCon(Rol::ControlEscolar);

        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::EsperaInformacion, $control, 'Falta la CURP legible');
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $alumno);
        $this->servicio->cambiar($tramite, EstadoTramite::ListoParaEntrega, $control);

        $this->assertSame(
            ['recibido', 'en_revision', 'espera_informacion', 'en_revision', 'listo_para_entrega'],
            $this->historial($tramite),
        );
        $this->assertDatabaseHas('tramite_historial', [
            'tramite_id' => $tramite->id,
            'estado_nuevo' => 'espera_informacion',
            'motivo' => 'Falta la CURP legible',
            'usuario_id' => $control->id,
        ]);
        $this->assertDatabaseHas('tramite_historial', [
            'tramite_id' => $tramite->id,
            'estado_anterior' => 'espera_informacion',
            'estado_nuevo' => 'en_revision',
            'usuario_id' => $alumno->id,
        ]);
    }

    public function test_pedir_informacion_exige_decir_que_falta(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);

        $this->expectException(TransicionInvalidaException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::EsperaInformacion, $control);
    }

    public function test_solo_el_solicitante_completa_la_informacion(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::EsperaInformacion, $control, 'Falta acta');

        $otroAlumno = $this->usuarioCon(Rol::Alumno);

        try {
            $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $otroAlumno);
            $this->fail('Otro alumno no debe poder completar un trámite ajeno.');
        } catch (AuthorizationException) {
            $this->assertSame(EstadoTramite::EsperaInformacion, $tramite->fresh()?->estado);
        }
    }

    public function test_el_personal_no_completa_en_nombre_del_alumno(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::EsperaInformacion, $control, 'Falta acta');

        $this->expectException(AuthorizationException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
    }

    public function test_rechazar_exige_motivo_y_lo_guarda(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);

        try {
            $this->servicio->cambiar($tramite, EstadoTramite::Rechazado, $control, '   ');
            $this->fail('Debió exigir motivo.');
        } catch (TransicionInvalidaException) {
            $this->assertSame(EstadoTramite::EnRevision, $tramite->fresh()?->estado);
        }

        $this->servicio->cambiar($tramite, EstadoTramite::Rechazado, $control, 'Falta el acta de nacimiento');

        $this->assertDatabaseHas('tramite_historial', [
            'tramite_id' => $tramite->id,
            'estado_nuevo' => 'rechazado',
            'motivo' => 'Falta el acta de nacimiento',
        ]);
    }

    public function test_cancelar_es_final(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);

        $this->servicio->cambiar($tramite, EstadoTramite::Cancelado, $control, 'El aspirante desistió');

        $this->expectException(TransicionInvalidaException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
    }

    public function test_no_se_cancela_un_tramite_listo_para_entrega(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::ListoParaEntrega, $control);

        $this->expectException(TransicionInvalidaException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::Cancelado, $control, 'Ya no se requiere');
    }

    public function test_cancelar_sin_motivo_no_procede(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(TransicionInvalidaException::class);
        try {
            $this->servicio->cambiar($tramite, EstadoTramite::Cancelado, $this->usuarioCon(Rol::ControlEscolar), '   ');
        } finally {
            $this->assertSame(EstadoTramite::Recibido, $tramite->fresh()?->estado);
        }
    }

    public function test_transicion_invalida_no_cambia_nada(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);

        $this->expectException(TransicionInvalidaException::class);

        try {
            $this->servicio->cambiar($tramite, EstadoTramite::Entregado, $control);
        } finally {
            $this->assertSame(EstadoTramite::Recibido, $tramite->fresh()?->estado);
            $this->assertSame(1, $tramite->historial()->count());
        }
    }

    public function test_un_alumno_no_puede_tomar_revision(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(AuthorizationException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $this->usuarioCon(Rol::Alumno));
    }

    public function test_un_alumno_no_puede_cancelar(): void
    {
        $alumno = $this->usuarioCon(Rol::Alumno);
        $tramite = $this->tramiteDe($alumno);

        $this->expectException(AuthorizationException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::Cancelado, $alumno, 'Me equivoqué de trámite');
    }

    public function test_personal_no_puede_crear_tramites_a_nombre_propio(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->servicio->iniciar(TipoTramite::factory()->create(), $this->usuarioCon(Rol::ControlEscolar));
    }

    public function test_el_estado_no_se_puede_cambiar_fuera_del_servicio(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(LogicException::class);
        $tramite->estado = EstadoTramite::Entregado;
        $tramite->save();
    }

    public function test_el_folio_no_se_puede_modificar(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(LogicException::class);
        $tramite->folio = 'SE-2026-9999';
        $tramite->save();
    }

    public function test_la_base_rechaza_el_nombre_antiguo_listo(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(QueryException::class);
        DB::table('tramites')->where('id', $tramite->id)->update(['estado' => 'listo']);
    }

    public function test_la_base_rechaza_estados_invalidos_en_el_historial(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(QueryException::class);
        DB::table('tramite_historial')->insert([
            'tramite_id' => $tramite->id,
            'estado_nuevo' => 'inventado',
            'usuario_id' => $tramite->solicitante_id,
        ]);
    }
}
