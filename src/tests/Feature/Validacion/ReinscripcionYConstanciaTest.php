<?php

namespace Tests\Feature\Validacion;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Models\Tramite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Academico\ConDatosAcademicos;
use Tests\TestCase;

class ReinscripcionYConstanciaTest extends TestCase
{
    use ConDatosAcademicos, RefreshDatabase;

    private User $control;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->prepararAcademico('10', '7');
        DB::table('personas')->where('id', DB::table('alumnos')->where('id', $this->alumnoId)->value('persona_id'))->update(['curp' => 'PEPJ900101HCSRRN02', 'segundo_apellido' => 'Ruiz']);
        $this->control = $this->usuarioCon(Rol::ControlEscolar);
    }

    private function abrirReinscripcion(): void
    {
        $hoy = now(config('escolares.zona_horaria'));
        DB::table('periodos')->insert([
            'clave' => '27-1', 'nombre' => 'Enero–Abril 2027', 'fecha_inicio' => $hoy->copy()->addMonth()->toDateString(), 'fecha_fin' => $hoy->copy()->addMonths(4)->toDateString(),
            'inicio_reinscripcion' => $hoy->copy()->subDay()->toDateString(), 'fin_reinscripcion' => $hoy->copy()->addDays(5)->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function mover(Tramite $tramite, EstadoTramite $destino, ?string $motivo = null)
    {
        return $this->actingAs($this->control)->from(route('validacion.show', $tramite))
            ->post(route('validacion.mover', $tramite), ['destino' => $destino->value, 'motivo' => $motivo]);
    }

    public function test_reinscripcion_completa_con_los_documentos_del_formulario_real(): void
    {
        $this->actingAs($this->alumnoUsuario)->get(route('alumno.reinscripcion.index'))->assertOk()->assertSee('No hay un periodo de reinscripción abierto');
        $this->abrirReinscripcion();
        $this->actingAs($this->alumnoUsuario)->get(route('alumno.reinscripcion.index'))->assertOk()->assertSee('Recibo de caja validado')->assertSee('Kárdex');

        $this->actingAs($this->alumnoUsuario)->post(route('alumno.reinscripcion.store'))->assertSessionHasNoErrors();
        $this->actingAs($this->alumnoUsuario)->post(route('alumno.reinscripcion.store'))->assertSessionHasErrors('reinscripcion');   // una por periodo

        $reinscripcion = DB::table('reinscripciones')->first();
        $this->assertSame(2, (int) $reinscripcion->cuatrimestre);
        $tramite = Tramite::query()->findOrFail($reinscripcion->tramite_id);
        $this->assertSame('27-1', $tramite->periodo);

        $kardex = DB::table('tipos_documento')->where('clave', 'KARDEX')->value('id');
        $this->actingAs($this->alumnoUsuario)->post(route('alumno.reinscripcion.documento'), [
            'tipo_documento_id' => $kardex, 'archivo' => UploadedFile::fake()->create('kardex.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documentos', ['origen_tipo' => 'reinscripcion', 'origen_id' => $reinscripcion->id, 'tipo_documento_id' => $kardex]);

        $this->mover($tramite, EstadoTramite::EnRevision);
        $this->actingAs($this->control)->get(route('validacion.show', $tramite))->assertOk()->assertSee('pasa a 2.º cuatrimestre')->assertSee('Validar: listo para entrega');
        $this->mover($tramite, EstadoTramite::ListoParaEntrega)->assertSessionHasErrors('destino');   // faltan documentos
        $this->assertSame(EstadoTramite::EnRevision, $tramite->fresh()->estado);

        // Servicios Escolares valida los seis obligatorios.
        $persona = DB::table('alumnos')->where('id', $this->alumnoId)->value('persona_id');
        foreach (['RECIBO_CAJA', 'COMPROBANTE_SALUD', 'VIGENCIA_SEGURO', 'CURP', 'CREDENCIAL_ESTUDIANTE'] as $clave) {
            $tipo = DB::table('tipos_documento')->where('clave', $clave)->value('id')
                ?? DB::table('tipos_documento')->insertGetId(['clave' => $clave, 'nombre' => $clave, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('documentos')->insert(['uuid' => (string) Str::uuid(), 'persona_id' => $persona, 'tipo_documento_id' => $tipo, 'origen_tipo' => 'reinscripcion', 'origen_id' => $reinscripcion->id, 'ruta' => 'x.pdf', 'mime' => 'application/pdf', 'tamano' => 1, 'sha256' => str_repeat('b', 64), 'estado' => 'valido', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('documentos')->where('tipo_documento_id', $kardex)->update(['estado' => 'valido']);

        $this->mover($tramite, EstadoTramite::ListoParaEntrega)->assertSessionHasNoErrors();
        $this->assertSame('completa', DB::table('reinscripciones')->value('estado'));
        $this->assertSame(2, (int) DB::table('alumnos')->where('id', $this->alumnoId)->value('cuatrimestre_actual'));
    }

    public function test_no_se_reinscribe_quien_adeuda_cuatro_sin_resolucion_y_repite_conserva_cuatrimestre(): void
    {
        $this->abrirReinscripcion();
        DB::table('alumnos')->where('id', $this->alumnoId)->update(['situacion_academica' => 'reprobacion_acumulada']);
        $this->actingAs($this->alumnoUsuario)->post(route('alumno.reinscripcion.store'))->assertSessionHasErrors('reinscripcion');

        DB::table('alumnos')->where('id', $this->alumnoId)->update(['situacion_academica' => 'repite_cuatrimestre', 'cuatrimestre_actual' => 3]);
        $this->actingAs($this->alumnoUsuario)->post(route('alumno.reinscripcion.store'))->assertSessionHasNoErrors();
        $this->assertSame(3, (int) DB::table('reinscripciones')->value('cuatrimestre'));
    }

    public function test_constancia_emitida_con_qr_y_sha256_y_verificable(): void
    {
        $this->actingAs($this->alumnoUsuario)->post(route('alumno.constancias.store'))->assertSessionHasNoErrors();
        $tramite = Tramite::query()->firstOrFail();
        $this->assertSame('CONSTANCIA_ESTUDIOS', $tramite->tipo->clave);
        $this->assertNotNull($tramite->vence_el);

        $this->mover($tramite, EstadoTramite::EnRevision);
        $this->mover($tramite, EstadoTramite::ListoParaEntrega)->assertSessionHasErrors('destino');   // se valida emitiendo
        $this->actingAs($this->control)->get(route('validacion.show', $tramite))->assertSee('Emitir constancia');
        $this->actingAs($this->control)->post(route('validacion.emitir', $tramite))->assertSessionHasNoErrors();

        $emitido = DB::table('documentos_emitidos')->first();
        $this->assertSame(EstadoTramite::ListoParaEntrega, $tramite->fresh()->estado);
        $pdf = Storage::disk('local')->get($emitido->ruta);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertSame($emitido->sha256, hash('sha256', $pdf));
        $this->assertStringContainsString(' re ', $pdf);   // QR vectorial
        $this->assertStringContainsString('T0001', $pdf);

        // El alumno descarga; otro alumno no.
        $this->actingAs($this->alumnoUsuario)->get(route('alumno.tramites.show', $tramite))->assertSee('Descargar constancia');
        $this->actingAs($this->alumnoUsuario)->get(route('alumno.tramites.documento', $tramite))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->usuarioCon(Rol::Alumno))->get(route('alumno.tramites.documento', $tramite))->assertForbidden();

        // Verificación pública: por código y por archivo, sin sesión.
        auth()->logout();
        $this->get(route('verificar.mostrar', $emitido->codigo_verificacion))->assertOk()->assertSee('Documento válido')->assertSee('Ana P. R. · matrícula T0001')->assertDontSee('PEPJ900101HCSRRN02');
        $this->post(route('verificar.archivo'), ['archivo' => UploadedFile::fake()->createWithContent('c.pdf', $pdf)])->assertOk()->assertSee('El archivo es idéntico al emitido');
        $this->post(route('verificar.archivo'), ['archivo' => UploadedFile::fake()->createWithContent('c.pdf', $pdf.' ')])->assertOk()->assertSee('No encontrado');
        $this->get(route('verificar.mostrar', 'no-es-un-codigo'))->assertOk()->assertSee('No encontrado');

        // Revocación (Secretaría Académica).
        $secretaria = $this->usuarioCon(Rol::SecretariaAcademica);
        $this->actingAs($this->control)->post(route('documentos.emitidos.revocar', $emitido->codigo_verificacion), ['motivo' => 'x'])->assertForbidden();
        $this->actingAs($secretaria)->post(route('documentos.emitidos.revocar', $emitido->codigo_verificacion), ['motivo' => 'Emitida con datos erróneos'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('verificar.mostrar', $emitido->codigo_verificacion))->assertSee('Documento revocado');
    }

    public function test_solo_alumnos_activos_piden_constancia(): void
    {
        DB::table('alumnos')->where('id', $this->alumnoId)->update(['estatus' => 'baja_definitiva']);
        $this->actingAs($this->alumnoUsuario)->post(route('alumno.constancias.store'))->assertSessionHasErrors('constancia');
        $this->actingAs($this->usuarioCon(Rol::Alumno))->post(route('alumno.constancias.store'))->assertSessionHasErrors('constancia');
        $this->assertSame(0, Tramite::query()->count());
    }
}
