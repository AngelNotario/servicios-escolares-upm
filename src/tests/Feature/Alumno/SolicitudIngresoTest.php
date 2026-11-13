<?php

namespace Tests\Feature\Alumno;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Models\Tramite;
use App\Models\Preregistro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolicitudIngresoTest extends TestCase
{
    use ConDatosDeIngreso, RefreshDatabase;

    public function test_el_aspirante_envia_su_solicitud_y_recibe_folio(): void
    {
        $this->prepararIngreso();
        $aspirante = $this->usuarioCon(Rol::Alumno);

        $this->actingAs($aspirante)->get(route('alumno.ingreso.create'))
            ->assertOk()->assertSee('Solicitud de ingreso')->assertSee('Convocatoria de prueba');

        $respuesta = $this->actingAs($aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud());

        $tramite = Tramite::query()->sole();
        $respuesta->assertRedirect(route('alumno.tramites.show', $tramite));

        $this->assertSame(EstadoTramite::Recibido, $tramite->estado);
        $this->assertSame('INGRESO_SOLICITUD', $tramite->tipo->clave);
        $this->assertSame($aspirante->id, $tramite->solicitante_id);

        $preregistro = Preregistro::query()->sole();
        $this->assertSame($tramite->folio, $preregistro->folio);
        $this->assertSame('enviado', $preregistro->estado);
        $this->assertSame('PEPJ900101HCSRRN02', $preregistro->persona->curp);
        $this->assertSame('29000', $preregistro->persona->codigo_postal);
        $this->assertSame($preregistro->persona_id, $aspirante->fresh()->persona_id);
        $this->assertDatabaseHas('tramite_historial', ['tramite_id' => $tramite->id, 'estado_nuevo' => 'recibido']);
    }

    public function test_no_permite_dos_solicitudes_en_la_misma_convocatoria(): void
    {
        $this->prepararIngreso();
        $aspirante = $this->usuarioCon(Rol::Alumno);
        $this->actingAs($aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud());

        // Al volver al formulario lo lleva al seguimiento.
        $this->actingAs($aspirante)->get(route('alumno.ingreso.create'))
            ->assertRedirect(route('alumno.tramites.show', Tramite::query()->sole()));

        $this->actingAs($aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud())
            ->assertSessionHasErrors('solicitud');
        $this->assertSame(1, Tramite::query()->count());
    }

    public function test_la_curp_ya_registrada_por_otra_cuenta_se_rechaza(): void
    {
        $this->prepararIngreso();
        $this->actingAs($this->usuarioCon(Rol::Alumno))->post(route('alumno.ingreso.store'), $this->datosSolicitud());

        $this->actingAs($this->usuarioCon(Rol::Alumno))->post(route('alumno.ingreso.store'), $this->datosSolicitud(['correo' => 'otro@example.com']))
            ->assertSessionHasErrors('curp');
        $this->assertSame(1, Preregistro::query()->count());
    }

    public function test_valida_en_el_servidor(): void
    {
        $this->prepararIngreso();
        $aspirante = $this->usuarioCon(Rol::Alumno);

        $this->actingAs($aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud([
            'curp' => 'PEPJ900101HCSRRN05',          // dígito verificador incorrecto
            'telefono' => '12345',
            'codigo_postal' => 'ABCDE',
            'bachillerato_promedio' => '11',
            'modalidad_id' => $this->ingreso['dual'],   // la carrera no se ofrece en dual
            'privacidad' => null,
        ]))->assertSessionHasErrors(['curp', 'telefono', 'codigo_postal', 'bachillerato_promedio', 'modalidad_id', 'privacidad']);

        $this->actingAs($aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud(['fecha_nacimiento' => '1991-02-02']))
            ->assertSessionHasErrors('curp');

        $this->assertSame(0, Tramite::query()->count());
    }

    public function test_sin_convocatoria_abierta_no_se_puede_enviar(): void
    {
        $this->prepararIngreso(abierta: false);
        $aspirante = $this->usuarioCon(Rol::Alumno);

        $this->actingAs($aspirante)->get(route('alumno.ingreso.create'))->assertOk()->assertSee('No hay una convocatoria de ingreso abierta');
        $this->actingAs($aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud())->assertSessionHasErrors('solicitud');
        $this->assertSame(0, Tramite::query()->count());
    }

    public function test_el_personal_no_usa_el_portal_del_alumno(): void
    {
        $this->prepararIngreso();

        foreach ([Rol::ControlEscolar, Rol::SecretariaAcademica, Rol::Admin] as $rol) {
            $this->actingAs($this->usuarioCon($rol))->get(route('alumno.ingreso.create'))->assertForbidden();
        }
    }

    public function test_sin_sesion_pide_iniciar_sesion(): void
    {
        $this->get(route('alumno.panel'))->assertRedirect(route('login'));
        $this->get(route('alumno.ingreso.create'))->assertRedirect(route('login'));
    }

    public function test_el_alumno_entra_directo_a_su_panel(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Alumno))->get(route('inicio'))->assertRedirect(route('alumno.panel'));
        $this->actingAs($this->usuarioCon(Rol::ControlEscolar))->get(route('inicio'))->assertOk();
    }
}
