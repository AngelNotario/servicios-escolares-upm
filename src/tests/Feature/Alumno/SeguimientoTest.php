<?php

namespace Tests\Feature\Alumno;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguimientoTest extends TestCase
{
    use ConDatosDeIngreso, RefreshDatabase;

    private User $aspirante;

    private Tramite $tramite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararIngreso();
        $this->aspirante = $this->usuarioCon(Rol::Alumno);
        $this->actingAs($this->aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud());
        $this->tramite = Tramite::query()->sole();
    }

    public function test_panel_lista_y_detalle_del_tramite(): void
    {
        $this->actingAs($this->aspirante)->get(route('alumno.panel'))->assertOk()->assertSee($this->tramite->folio);
        $this->actingAs($this->aspirante)->get(route('alumno.tramites.index'))->assertOk()->assertSee('Solicitud de ingreso');
        $this->actingAs($this->aspirante)->get(route('alumno.tramites.show', $this->tramite))
            ->assertOk()->assertSee($this->tramite->folio)->assertSee('Recibido')->assertSee('Ingeniería de prueba');
        $this->actingAs($this->aspirante)->get(route('alumno.tramites.comprobante', $this->tramite))
            ->assertOk()->assertSee('Comprobante de trámite')->assertSee('PEPJ900101HCSRRN02');
        $this->actingAs($this->aspirante)->get(route('alumno.perfil'))->assertOk()->assertSee('Perfil de ingreso del aspirante');
    }

    public function test_un_alumno_no_ve_tramites_de_otro(): void
    {
        $otro = $this->usuarioCon(Rol::Alumno);

        $this->actingAs($otro)->get(route('alumno.tramites.show', $this->tramite))->assertForbidden();
        $this->actingAs($otro)->get(route('alumno.tramites.comprobante', $this->tramite))->assertForbidden();
        $this->actingAs($otro)->post(route('alumno.tramites.completar', $this->tramite), ['respuesta' => 'No es mío'])->assertForbidden();
        $this->actingAs($otro)->get(route('alumno.tramites.index'))->assertOk()->assertDontSee($this->tramite->folio);
    }

    public function test_completa_la_informacion_que_pide_servicios_escolares(): void
    {
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $servicio = app(TramiteEstadoService::class);
        $servicio->cambiar($this->tramite, EstadoTramite::EnRevision, $control);
        $servicio->cambiar($this->tramite, EstadoTramite::EsperaInformacion, $control, 'Falta tu acta de nacimiento legible');

        $this->actingAs($this->aspirante)->get(route('alumno.panel'))->assertSee('Servicios Escolares te pidió información');
        $this->actingAs($this->aspirante)->get(route('alumno.tramites.show', $this->tramite))
            ->assertOk()->assertSee('Falta tu acta de nacimiento legible')->assertSee('Enviar respuesta');

        $this->actingAs($this->aspirante)->post(route('alumno.tramites.completar', $this->tramite), ['respuesta' => ''])
            ->assertSessionHasErrors('respuesta');

        $this->actingAs($this->aspirante)->post(route('alumno.tramites.completar', $this->tramite), ['respuesta' => 'Ya subí el acta escaneada'])
            ->assertRedirect(route('alumno.tramites.show', $this->tramite));

        $this->assertSame(EstadoTramite::EnRevision, $this->tramite->fresh()->estado);
        $this->assertDatabaseHas('tramite_historial', [
            'tramite_id' => $this->tramite->id, 'estado_nuevo' => 'en_revision', 'usuario_id' => $this->aspirante->id, 'motivo' => 'Ya subí el acta escaneada',
        ]);
    }

    public function test_no_completa_si_no_le_pidieron_informacion(): void
    {
        $this->actingAs($this->aspirante)->post(route('alumno.tramites.completar', $this->tramite), ['respuesta' => 'Hola, ¿cómo va?'])
            ->assertSessionHasErrors('respuesta');
        $this->assertSame(EstadoTramite::Recibido, $this->tramite->fresh()->estado);
    }
}
