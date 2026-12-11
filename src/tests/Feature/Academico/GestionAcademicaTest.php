<?php

namespace Tests\Feature\Academico;

use App\Core\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cierre de actas, corrección en tres pasos y resolución de alumnos no promovidos (doc 16).
 */
class GestionAcademicaTest extends TestCase
{
    use ConDatosAcademicos, RefreshDatabase;

    private User $control;

    private User $secretaria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararAcademico('10', '7');
        $this->control = $this->usuarioCon(Rol::ControlEscolar);
        $this->secretaria = $this->usuarioCon(Rol::SecretariaAcademica);
    }

    private function acta(int $indice = 0): int
    {
        return (int) DB::table('actas')->where('grupo_id', $this->grupos[$indice])->value('id');
    }

    private function capturarYCerrar(float $calificacion = 8): void
    {
        $this->actingAs($this->docente)->post(route('academico.calificar', $this->inscripciones[0]), ['calificacion' => $calificacion])->assertSessionHasNoErrors();
        $this->actingAs($this->control)->post(route('academico.actas.cerrar', $this->acta()))->assertSessionHasNoErrors();
    }

    public function test_servicios_escolares_cierra_el_acta_solo_completa(): void
    {
        $this->actingAs($this->control)->get(route('academico.actas'))->assertOk()->assertSee('Programación de prueba')->assertSee('0 / 1');
        $this->actingAs($this->control)->post(route('academico.actas.cerrar', $this->acta()))
            ->assertSessionHasErrors(['acta' => 'No se puede cerrar: 1 alumno(s) sin calificación.']);

        $this->capturarYCerrar();
        $acta = DB::table('actas')->where('id', $this->acta())->first();
        $this->assertSame('cerrada', $acta->estado);
        $this->assertSame($this->control->id, (int) $acta->cerrada_por);
        $this->assertDatabaseHas('bitacora_cambios', ['entidad' => 'actas', 'entidad_id' => $acta->id, 'usuario_id' => $this->control->id]);

        // Ya no se captura directamente.
        $this->actingAs($this->docente)->post(route('academico.calificar', $this->inscripciones[0]), ['calificacion' => 9])->assertSessionHasErrors('calificacion');
        $this->actingAs($this->docente)->post(route('academico.actas.cerrar', $this->acta(1)))->assertForbidden();
        $this->actingAs($this->secretaria)->post(route('academico.actas.cerrar', $this->acta(1)))->assertForbidden();
    }

    public function test_correccion_docente_solicita_sac_autoriza_y_servicios_escolares_aplica(): void
    {
        $this->capturarYCerrar(8);

        $this->actingAs($this->docente)->get(route('academico.index', ['grupo' => $this->grupos[0]]))->assertOk()->assertSee('Solicitar corrección');
        $solicitar = fn (array $datos) => $this->actingAs($this->docente)->post(route('academico.correcciones.solicitar', $this->inscripciones[0]), $datos);
        $solicitar(['calificacion' => 6, 'motivo' => 'Error de captura'])->assertSessionHasErrors('calificacion');   // menos de 7 → 0
        $solicitar(['calificacion' => 8, 'motivo' => 'Error de captura'])->assertSessionHasErrors('calificacion');   // igual
        $solicitar(['calificacion' => 9.5, 'motivo' => ''])->assertSessionHasErrors('motivo');
        $solicitar(['calificacion' => 9.5, 'motivo' => 'Faltó sumar el proyecto integrador'])->assertSessionHasNoErrors();
        $solicitar(['calificacion' => 9, 'motivo' => 'Otra'])->assertSessionHasErrors('calificacion');                // ya hay una en trámite

        $id = (int) DB::table('correcciones_calificacion')->value('id');
        // Servicios Escolares no aplica sin visto bueno; el docente no autoriza.
        $this->actingAs($this->control)->post(route('academico.correcciones.aplicar', $id))->assertSessionHasErrors('correccion');
        $this->actingAs($this->docente)->post(route('academico.correcciones.resolver', $id), ['decision' => 'autorizar'])->assertForbidden();

        $this->actingAs($this->secretaria)->get(route('academico.correcciones'))->assertOk()->assertSee('Dar visto bueno')->assertSee('Faltó sumar el proyecto integrador');
        $this->actingAs($this->secretaria)->post(route('academico.correcciones.resolver', $id), ['decision' => 'autorizar'])->assertSessionHasNoErrors();
        $this->assertSame('autorizada', DB::table('correcciones_calificacion')->value('estado'));
        $this->assertSame('8.00', DB::table('inscripciones_materia')->where('id', $this->inscripciones[0])->value('calificacion_final'));   // aún no cambia

        $this->actingAs($this->secretaria)->post(route('academico.correcciones.aplicar', $id))->assertForbidden();
        $this->actingAs($this->control)->post(route('academico.correcciones.aplicar', $id))->assertSessionHasNoErrors();

        $correccion = DB::table('correcciones_calificacion')->first();
        $this->assertSame('aplicada', $correccion->estado);
        $this->assertSame($this->secretaria->id, (int) $correccion->autorizada_por);
        $this->assertSame($this->control->id, (int) $correccion->aplicada_por);
        $this->assertSame('9.50', DB::table('inscripciones_materia')->where('id', $this->inscripciones[0])->value('calificacion_final'));
        $this->assertSame('9.50', DB::table('calificaciones')->value('calificacion'));
    }

    public function test_sac_puede_rechazar_con_motivo(): void
    {
        $this->capturarYCerrar(8);
        $this->actingAs($this->docente)->post(route('academico.correcciones.solicitar', $this->inscripciones[0]), ['calificacion' => 10, 'motivo' => 'Revisión'])->assertSessionHasNoErrors();
        $id = (int) DB::table('correcciones_calificacion')->value('id');

        $this->actingAs($this->secretaria)->post(route('academico.correcciones.resolver', $id), ['decision' => 'rechazar'])->assertSessionHasErrors('motivo');
        $this->actingAs($this->secretaria)->post(route('academico.correcciones.resolver', $id), ['decision' => 'rechazar', 'motivo' => 'Sin evidencia'])->assertSessionHasNoErrors();
        $this->assertSame('rechazada', DB::table('correcciones_calificacion')->value('estado'));
        $this->assertSame('8.00', DB::table('inscripciones_materia')->where('id', $this->inscripciones[0])->value('calificacion_final'));

        // Con la anterior resuelta, el docente puede volver a solicitar.
        $this->actingAs($this->docente)->post(route('academico.correcciones.solicitar', $this->inscripciones[0]), ['calificacion' => 10, 'motivo' => 'Con evidencia'])->assertSessionHasNoErrors();
    }

    public function test_alumno_que_adeuda_cuatro_asignaturas_baja_o_repite(): void
    {
        DB::table('alumnos')->where('id', $this->alumnoId)->update(['situacion_academica' => 'reprobacion_acumulada', 'reprobadas_acumuladas' => 4]);
        DB::table('alertas')->insert(['tipo' => 'reprobacion_acumulada', 'severidad' => 'critica', 'alumno_id' => $this->alumnoId, 'mensaje' => 'x', 'estado' => 'abierta', 'clave_unica' => "reprobacion_acumulada:alumno:{$this->alumnoId}", 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->control)->get(route('academico.situacion'))->assertOk()->assertSee('T0001')->assertSee('4 asignaturas');
        $resolver = fn (array $datos, ?User $por = null) => $this->actingAs($por ?? $this->control)->post(route('academico.situacion.resolver', $this->alumnoId), $datos);

        $resolver(['resolucion' => 'repetir_cuatrimestre', 'motivo' => 'x'], $this->secretaria)->assertForbidden();
        $resolver(['resolucion' => 'expulsion', 'motivo' => 'x'])->assertSessionHasErrors('resolucion');
        $resolver(['resolucion' => 'repetir_cuatrimestre', 'motivo' => 'El alumno eligió repetir (oficio 12/2026)'])->assertSessionHasNoErrors();

        $alumno = DB::table('alumnos')->where('id', $this->alumnoId)->first();
        $this->assertSame('repite_cuatrimestre', $alumno->situacion_academica);
        $this->assertSame('activo', $alumno->estatus);
        $this->assertDatabaseHas('casos_academicos', ['alumno_id' => $this->alumnoId, 'estado' => 'resuelto', 'resolucion' => 'repetir_cuatrimestre', 'resuelto_por' => $this->control->id]);
        $this->assertDatabaseHas('situacion_academica_historial', ['alumno_id' => $this->alumnoId, 'situacion_nueva' => 'repite_cuatrimestre', 'origen' => 'manual']);
        $this->assertSame('atendida', DB::table('alertas')->value('estado'));

        // Ya resuelto: no se resuelve dos veces.
        $resolver(['resolucion' => 'baja', 'motivo' => 'x'])->assertSessionHasErrors('resolucion');
    }

    public function test_la_baja_cambia_el_estatus(): void
    {
        DB::table('alumnos')->where('id', $this->alumnoId)->update(['situacion_academica' => 'reprobacion_acumulada', 'reprobadas_acumuladas' => 4]);
        $this->actingAs($this->control)->post(route('academico.situacion.resolver', $this->alumnoId), ['resolucion' => 'baja', 'motivo' => 'Solicitó su baja'])->assertSessionHasNoErrors();

        $this->assertSame('baja_definitiva', DB::table('alumnos')->where('id', $this->alumnoId)->value('estatus'));
        $this->actingAs($this->control)->get(route('academico.situacion'))->assertSee('Baja')->assertSee('Solicitó su baja');
    }
}
