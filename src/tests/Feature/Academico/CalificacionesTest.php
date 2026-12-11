<?php

namespace Tests\Feature\Academico;

use App\Core\Enums\Rol;
use App\Modules\Academico\Services\SituacionAcademicaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CalificacionesTest extends TestCase
{
    use ConDatosAcademicos, RefreshDatabase;

    private function capturar(int $inscripcion, mixed $calificacion, $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->docente)
            ->from(route('academico.index'))
            ->post(route('academico.calificar', $inscripcion), ['calificacion' => $calificacion]);
    }

    public function test_sin_escala_confirmada_no_se_captura(): void
    {
        $this->prepararAcademico();

        $this->actingAs($this->docente)->get(route('academico.index'))
            ->assertOk()->assertSee('Captura deshabilitada')->assertSee('Programación de prueba');
        $this->capturar($this->inscripciones[0], 8)->assertSessionHasErrors('calificacion');
        $this->assertNull(DB::table('inscripciones_materia')->where('id', $this->inscripciones[0])->value('calificacion_final'));
    }

    public function test_el_docente_captura_y_se_recalculan_creditos_y_situacion(): void
    {
        $this->prepararAcademico('10', '7');

        $this->capturar($this->inscripciones[0], 8.5)->assertSessionHasNoErrors()->assertRedirect(route('academico.index'));
        $this->capturar($this->inscripciones[1], 0)->assertSessionHasNoErrors();   // menos de 7 se registra como 0

        $this->assertSame('acreditada', DB::table('inscripciones_materia')->where('id', $this->inscripciones[0])->value('estado'));
        $this->assertSame('no_acreditada', DB::table('inscripciones_materia')->where('id', $this->inscripciones[1])->value('estado'));
        $this->assertDatabaseHas('calificaciones', ['inscripcion_materia_id' => $this->inscripciones[0], 'capturada_por' => $this->docente->id]);

        $alumno = DB::table('alumnos')->where('id', $this->alumnoId)->first();
        $this->assertEquals(6.0, (float) $alumno->creditos_acumulados);
        $this->assertSame('irregular', $alumno->situacion_academica);
        $this->assertSame(1, (int) $alumno->reprobadas_acumuladas);   // asignaturas que adeuda (regla de 4, SE 11/12/2026)

        // Bitácora: cada captura y el cambio de situación del alumno.
        $this->assertSame(2, DB::table('bitacora_cambios')->where('entidad', 'inscripciones_materia')->where('usuario_id', $this->docente->id)->count());
        $this->assertTrue(DB::table('bitacora_cambios')->where('entidad', 'alumnos')->where('entidad_id', $this->alumnoId)->exists());

        // Corrige la segunda con el acta abierta: vuelve a regular.
        $this->capturar($this->inscripciones[1], 7)->assertSessionHasNoErrors();
        $alumno = DB::table('alumnos')->where('id', $this->alumnoId)->first();
        $this->assertEquals(10.0, (float) $alumno->creditos_acumulados);
        $this->assertSame('regular', $alumno->situacion_academica);
        $this->assertSame(2, DB::table('calificaciones')->count());
    }

    public function test_reglas_de_la_captura(): void
    {
        $this->prepararAcademico('10', '7');

        $this->capturar($this->inscripciones[0], 11)->assertSessionHasErrors('calificacion');        // fuera de escala
        $this->capturar($this->inscripciones[0], 'diez')->assertSessionHasErrors('calificacion');
        $this->capturar($this->inscripciones[0], 6.5)->assertSessionHasErrors('calificacion');       // menos de 7: se registra 0
        $this->capturar($this->inscripciones[0], 8.55)->assertSessionHasErrors('calificacion');      // un solo decimal, sin redondear

        $otroDocente = $this->usuarioCon(Rol::Docente);
        $this->capturar($this->inscripciones[0], 8, $otroDocente)->assertForbidden();                // no es su grupo

        DB::table('actas')->where('grupo_id', $this->grupos[0])->update(['estado' => 'cerrada', 'cerrada_por' => $this->docente->id, 'cerrada_at' => now()]);
        $this->capturar($this->inscripciones[0], 8)->assertSessionHasErrors('calificacion');         // acta cerrada

        DB::table('inscripciones_materia')->where('id', $this->inscripciones[1])->update(['estado' => 'baja']);
        $this->capturar($this->inscripciones[1], 8)->assertSessionHasErrors('calificacion');         // baja

        $this->capturar(999999, 8)->assertNotFound();
        $this->assertSame(0, DB::table('calificaciones')->count());
    }

    public function test_solo_el_docente_captura_y_el_personal_consulta(): void
    {
        $this->prepararAcademico('10', '7');

        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->actingAs($control)->get(route('academico.index'))->assertOk()->assertSee('Gestión académica')->assertSee('T0001');
        $this->capturar($this->inscripciones[0], 8, $control)->assertForbidden();
        $this->capturar($this->inscripciones[0], 8, $this->alumnoUsuario)->assertForbidden();
        $this->actingAs($this->alumnoUsuario)->get(route('academico.index'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::Admin))->get(route('academico.index'))->assertForbidden();
    }

    public function test_el_docente_entra_directo_a_sus_grupos(): void
    {
        $this->prepararAcademico('10', '7');

        $this->actingAs($this->docente)->get(route('inicio'))->assertRedirect(route('academico.index'));
        $this->actingAs($this->docente)->get(route('academico.index'))
            ->assertOk()->assertSee('Mis grupos')->assertDontSee('Gestión escolar')->assertDontSee('Indicadores');
    }

    public function test_reprobacion_acumulada_abre_una_sola_alerta(): void
    {
        $this->prepararAcademico('10', '7');
        $this->parametro('max_reprobadas_acumuladas', '2', 'entero');
        DB::table('inscripciones_materia')->whereIn('id', $this->inscripciones)->update(['estado' => 'reprobada_definitiva']);

        $servicio = app(SituacionAcademicaService::class);
        $resultado = $servicio->recalcular($this->alumnoId);
        $servicio->recalcular($this->alumnoId);

        $this->assertSame('reprobacion_acumulada', $resultado['situacion']);
        $this->assertSame(2, $resultado['reprobadas']);
        $this->assertSame(1, DB::table('alertas')->where('alumno_id', $this->alumnoId)->where('tipo', 'reprobacion_acumulada')->count());
        $this->assertSame('critica', DB::table('alertas')->where('alumno_id', $this->alumnoId)->value('severidad'));
    }

    public function test_umbral_de_riesgo_solo_si_esta_definido(): void
    {
        $this->prepararAcademico('10', '7');
        DB::table('inscripciones_materia')->where('id', $this->inscripciones[0])->update(['estado' => 'reprobada_definitiva']);

        $servicio = app(SituacionAcademicaService::class);
        $this->assertSame('irregular', $servicio->recalcular($this->alumnoId)['situacion']);   // umbral sin valor

        $this->parametro('umbral_riesgo_reprobadas', '1', 'entero');
        $this->assertSame('en_riesgo', app(SituacionAcademicaService::class)->recalcular($this->alumnoId)['situacion']);
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'riesgo_academico')->count());
    }

    public function test_repite_cuatrimestre_no_se_sobrescribe(): void
    {
        $this->prepararAcademico('10', '7');
        DB::table('alumnos')->where('id', $this->alumnoId)->update(['situacion_academica' => 'repite_cuatrimestre']);

        $this->assertSame('repite_cuatrimestre', app(SituacionAcademicaService::class)->recalcular($this->alumnoId)['situacion']);
    }

    public function test_el_alumno_ve_su_historial(): void
    {
        $this->prepararAcademico('10', '7');
        $this->capturar($this->inscripciones[0], 9);

        $this->actingAs($this->alumnoUsuario)->get(route('alumno.historial'))
            ->assertOk()->assertSee('T0001')->assertSee('Programación de prueba')->assertSee('Acreditada')->assertSee('de 100');

        $aspirante = $this->usuarioCon(Rol::Alumno);
        $this->actingAs($aspirante)->get(route('alumno.historial'))->assertOk()->assertSee('cuando ya eres alumno inscrito');
        $this->actingAs($this->docente)->get(route('alumno.historial'))->assertForbidden();
    }
}
