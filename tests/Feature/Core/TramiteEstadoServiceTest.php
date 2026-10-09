<?php

namespace Tests\Feature\Core;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Events\TramiteCambioEstado;
use App\Core\Exceptions\TransicionInvalidaException;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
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

    private function tramiteRecibido(): Tramite
    {
        return $this->servicio->iniciar(TipoTramite::factory()->create(), $this->usuarioCon(Rol::Alumno));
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

    public function test_flujo_completo_hasta_entregado_deja_historial_ordenado(): void
    {
        $tramite = $this->tramiteRecibido();
        $control = $this->usuarioCon(Rol::ControlEscolar);

        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::Listo, $control);
        $this->servicio->cambiar($tramite, EstadoTramite::Entregado, $control);

        $this->assertSame(EstadoTramite::Entregado, $tramite->fresh()?->estado);
        $this->assertSame(
            ['recibido', 'en_revision', 'listo', 'entregado'],
            $tramite->historial()->get()->map(fn ($h) => $h->estado_nuevo->value)->all(),
        );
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

    public function test_un_alumno_no_puede_validar(): void
    {
        $tramite = $this->tramiteRecibido();
        $alumno = $this->usuarioCon(Rol::Alumno);

        $this->expectException(AuthorizationException::class);
        $this->servicio->cambiar($tramite, EstadoTramite::EnRevision, $alumno);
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

    public function test_la_base_rechaza_estados_fuera_del_catalogo(): void
    {
        $tramite = $this->tramiteRecibido();

        $this->expectException(QueryException::class);
        DB::table('tramites')->where('id', $tramite->id)->update(['estado' => 'inventado']);
    }
}
