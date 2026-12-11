<?php

namespace Tests\Feature\Validacion;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Models\Tramite;
use App\Core\Services\DiasHabiles;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Feature\Alumno\ConDatosDeIngreso;
use Tests\TestCase;

class BandejaTest extends TestCase
{
    use ConDatosDeIngreso, RefreshDatabase;

    private User $aspirante;

    private User $control;

    private Tramite $tramite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararIngreso();
        $this->aspirante = $this->usuarioCon(Rol::Alumno);
        $this->actingAs($this->aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud())->assertSessionHasNoErrors();
        $this->tramite = Tramite::query()->firstOrFail();
        $this->control = $this->usuarioCon(Rol::ControlEscolar);
    }

    private function mover(EstadoTramite $destino, ?string $motivo = null, ?User $por = null)
    {
        return $this->actingAs($por ?? $this->control)
            ->from(route('validacion.show', $this->tramite))
            ->post(route('validacion.mover', $this->tramite), ['destino' => $destino->value, 'motivo' => $motivo]);
    }

    private function documento(string $clave, string $estado = 'valido'): void
    {
        $persona = DB::table('users')->where('id', $this->aspirante->id)->value('persona_id');
        $tipo = DB::table('tipos_documento')->where('clave', $clave)->value('id');
        DB::table('documentos')->insert([
            'uuid' => (string) Str::uuid(), 'persona_id' => $persona, 'tipo_documento_id' => $tipo,
            'origen_tipo' => 'preregistro', 'origen_id' => DB::table('preregistros')->value('id'),
            'ruta' => 'documentos/prueba.pdf', 'mime' => 'application/pdf', 'tamano' => 10, 'sha256' => str_repeat('a', 64),
            'estado' => $estado, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function planActivo(): void
    {
        DB::table('planes_estudio')->insert(['carrera_id' => $this->ingreso['carrera'], 'clave' => 'NME-2024', 'nombre' => 'Plan de prueba', 'vigente_desde' => '2024-09-01', 'total_cuatrimestres' => 10, 'total_creditos' => 337.48, 'activo' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_la_bandeja_lista_y_atiende_con_plazos_en_dias_habiles(): void
    {
        $this->assertNotNull($this->tramite->vence_el);   // 3 días hábiles desde la recepción

        $this->actingAs($this->control)->get(route('validacion.index'))
            ->assertOk()->assertSee($this->tramite->folio)->assertSee('Juan Pérez Ruiz')->assertSee('Solicitud en ventanilla');
        $this->actingAs($this->control)->get(route('validacion.index', ['q' => 'PEPJ900101']))->assertSee($this->tramite->folio);
        $this->actingAs($this->control)->get(route('validacion.index', ['q' => 'no-existe']))->assertDontSee($this->tramite->folio);

        $this->actingAs($this->control)->get(route('validacion.show', $this->tramite))
            ->assertOk()->assertSee('Tomar en revisión')->assertSee('Constancia de CURP')->assertSee('No entregado');

        $this->mover(EstadoTramite::EnRevision)->assertRedirect(route('validacion.show', $this->tramite));
        $hoy = now(config('escolares.zona_horaria'));
        $this->assertSame(DiasHabiles::sumar($hoy, 3)->toDateString(), $this->tramite->fresh()->vence_el->toDateString());
        $this->assertSame('en_revision', DB::table('preregistros')->value('estado'));

        $this->mover(EstadoTramite::EsperaInformacion)->assertSessionHasErrors('motivo');
        $this->mover(EstadoTramite::EsperaInformacion, 'Sube tu acta de nacimiento legible')->assertSessionHasNoErrors();
        $this->assertSame(EstadoTramite::EsperaInformacion, $this->tramite->fresh()->estado);

        $this->actingAs($this->aspirante)->get(route('alumno.tramites.show', $this->tramite))
            ->assertOk()->assertSee('Sube tu acta de nacimiento legible');
    }

    public function test_cancelar_pide_motivo_y_cierra_la_solicitud(): void
    {
        $this->mover(EstadoTramite::Cancelado)->assertSessionHasErrors('motivo');
        $this->assertSame(EstadoTramite::Recibido, $this->tramite->fresh()->estado);

        $this->mover(EstadoTramite::Cancelado, 'El aspirante desistió por escrito')->assertSessionHasNoErrors();
        $tramite = $this->tramite->fresh();
        $this->assertSame(EstadoTramite::Cancelado, $tramite->estado);
        $this->assertNull($tramite->vence_el);
        $preregistro = DB::table('preregistros')->first();
        $this->assertSame('cancelado', $preregistro->estado);
        $this->assertSame('El aspirante desistió por escrito', $preregistro->motivo_resolucion);
    }

    public function test_la_matricula_se_asigna_solo_con_requisitos_completos(): void
    {
        $this->mover(EstadoTramite::EnRevision);
        $this->planActivo();

        // La solicitud de ingreso no se valida por el botón general: se valida asignando matrícula.
        $this->mover(EstadoTramite::ListoParaEntrega)->assertSessionHasErrors('destino');

        $asignar = fn (array $datos) => $this->actingAs($this->control)->from(route('validacion.show', $this->tramite))
            ->post(route('validacion.matricula', $this->tramite), $datos);

        $asignar(['matricula' => '2701001'])->assertSessionHasErrors(['matricula' => 'Faltan requisitos validados: Constancia de CURP, Acta de nacimiento.']);

        $this->documento('CURP');
        $this->documento('ACTA', 'pendiente');
        $asignar(['matricula' => '2701001'])->assertSessionHasErrors('matricula');

        DB::table('documentos')->update(['estado' => 'valido']);
        $asignar(['matricula' => 'x'])->assertSessionHasErrors('matricula');
        $asignar(['matricula' => '2701001'])->assertSessionHasNoErrors()->assertRedirect(route('validacion.show', $this->tramite));

        $alumno = DB::table('alumnos')->first();
        $this->assertSame('2701001', $alumno->matricula);
        $this->assertFalse((bool) $alumno->inscripcion_condicionada);
        $this->assertSame('aceptado', DB::table('preregistros')->value('estado'));
        $this->assertSame(EstadoTramite::ListoParaEntrega, $this->tramite->fresh()->estado);
        $this->assertDatabaseHas('bitacora_cambios', ['entidad' => 'alumnos', 'entidad_id' => $alumno->id, 'operacion' => 'crear']);

        // El aspirante ya es alumno: su panel muestra la trayectoria.
        $this->actingAs($this->aspirante)->get(route('alumno.panel'))->assertOk()->assertSee('Mi trayectoria')->assertSee('2701001');
        $this->mover(EstadoTramite::Entregado)->assertSessionHasNoErrors();
    }

    public function test_inscripcion_condicionada_por_certificado_con_seis_meses(): void
    {
        $certificado = DB::table('tipos_documento')->where('clave', 'CERT_BACHILLERATO')->value('id')
            ?? DB::table('tipos_documento')->insertGetId(['clave' => 'CERT_BACHILLERATO', 'nombre' => 'Certificado de bachillerato', 'verificacion_sugerida' => 'qr', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('convocatoria_documentos')->insert(['convocatoria_id' => $this->ingreso['convocatoria'], 'tipo_documento_id' => $certificado]);
        $this->mover(EstadoTramite::EnRevision);
        $this->planActivo();
        $this->documento('CURP');
        $this->documento('ACTA');

        $this->actingAs($this->control)->post(route('validacion.matricula', $this->tramite), ['matricula' => '2701002'])
            ->assertSessionHasErrors(['matricula' => 'Faltan requisitos validados: Certificado de bachillerato.']);

        $this->actingAs($this->control)->post(route('validacion.matricula', $this->tramite), ['matricula' => '2701002', 'condicionada' => '1'])
            ->assertSessionHasNoErrors();

        $alumno = DB::table('alumnos')->first();
        $this->assertTrue((bool) $alumno->inscripcion_condicionada);
        $this->assertSame(now(config('escolares.zona_horaria'))->addMonthsNoOverflow(6)->toDateString(), $alumno->certificado_limite);
        $this->assertStringContainsString('Inscripción condicionada', (string) DB::table('tramite_historial')->where('estado_nuevo', 'listo_para_entrega')->value('motivo'));
    }

    public function test_sin_plan_activo_o_matricula_repetida_no_se_asigna(): void
    {
        $this->mover(EstadoTramite::EnRevision);
        $this->documento('CURP');
        $this->documento('ACTA');

        $this->actingAs($this->control)->post(route('validacion.matricula', $this->tramite), ['matricula' => '2701003'])
            ->assertSessionHasErrors(['matricula' => 'El programa no tiene un plan de estudios activo; regístralo en Administración → Planes de estudio.']);

        $this->planActivo();
        $persona = DB::table('personas')->insertGetId(['uuid' => (string) Str::uuid(), 'curp' => 'XEXX010101HDFXXX09', 'nombres' => 'Otro', 'primer_apellido' => 'Alumno', 'fecha_nacimiento' => '2000-01-01', 'sexo' => 'H', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('alumnos')->insert(['persona_id' => $persona, 'matricula' => '2701003', 'carrera_id' => $this->ingreso['carrera'], 'plan_estudio_id' => DB::table('planes_estudio')->value('id'), 'modalidad_id' => $this->ingreso['escolarizada'], 'periodo_ingreso_id' => DB::table('periodos')->value('id'), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->control)->post(route('validacion.matricula', $this->tramite), ['matricula' => '2701003'])
            ->assertSessionHasErrors(['matricula' => 'La matrícula 2701003 ya está asignada a otro alumno.']);
    }

    public function test_solicitud_presencial_crea_la_cuenta_del_aspirante(): void
    {
        $this->actingAs($this->control)->get(route('validacion.presencial.create'))->assertOk()->assertSee('Solicitud de ingreso en ventanilla');

        $respuesta = $this->actingAs($this->control)->post(route('validacion.presencial.store'), $this->datosSolicitud([
            'nombres' => 'Ana', 'primer_apellido' => 'López', 'segundo_apellido' => 'Díaz', 'curp' => 'LODA000101MCSPZNA2',
            'fecha_nacimiento' => '2000-01-01', 'sexo' => 'M', 'correo' => 'ana.ventanilla@example.com',
        ]));
        $respuesta->assertSessionHasNoErrors();

        $tramite = Tramite::query()->where('canal', 'presencial')->firstOrFail();
        $respuesta->assertRedirect(route('validacion.show', $tramite));
        $this->assertSame(['capturado_por' => $this->control->id], array_intersect_key($tramite->datos, ['capturado_por' => 0]));

        $cuenta = User::query()->where('email', 'ana.ventanilla@example.com')->firstOrFail();
        $this->assertTrue($cuenta->hasRole(Rol::Alumno->value));
        preg_match('/contraseña temporal (\S+) /', (string) session('status'), $m);
        $this->assertTrue(Hash::check($m[1], $cuenta->password));

        // El correo de una cuenta del personal no se reutiliza.
        $this->actingAs($this->control)->post(route('validacion.presencial.store'), $this->datosSolicitud(['correo' => $this->control->email, 'curp' => 'LODA000101MCSPZNA2', 'nombres' => 'Ana', 'fecha_nacimiento' => '2000-01-01', 'sexo' => 'M']))
            ->assertSessionHasErrors('correo');
    }

    public function test_permisos_de_la_bandeja(): void
    {
        $this->actingAs($this->aspirante)->get(route('validacion.index'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::Docente))->get(route('validacion.index'))->assertForbidden();

        $secretaria = $this->usuarioCon(Rol::SecretariaAcademica);
        $this->actingAs($secretaria)->get(route('validacion.show', $this->tramite))->assertOk()->assertDontSee('Tomar en revisión');
        $this->mover(EstadoTramite::EnRevision, null, $secretaria)->assertForbidden();
        $this->actingAs($secretaria)->get(route('validacion.presencial.create'))->assertForbidden();
    }

    public function test_filtro_de_vencidos(): void
    {
        DB::table('tramites')->update(['vence_el' => now()->subDays(10)->toDateString()]);

        $this->actingAs($this->control)->get(route('validacion.index', ['vencidos' => 1]))->assertOk()->assertSee($this->tramite->folio)->assertSee('Vencido');
        DB::table('tramites')->update(['vence_el' => now()->addDays(10)->toDateString()]);
        $this->actingAs($this->control)->get(route('validacion.index', ['vencidos' => 1]))->assertDontSee($this->tramite->folio);
    }

    public function test_dias_habiles_saltan_el_fin_de_semana(): void
    {
        $viernes = CarbonImmutable::parse('2026-12-11');
        $this->assertSame('2026-12-14', DiasHabiles::sumar($viernes, 1)->toDateString());
        $this->assertSame('2026-12-16', DiasHabiles::sumar($viernes, 3)->toDateString());
    }
}
