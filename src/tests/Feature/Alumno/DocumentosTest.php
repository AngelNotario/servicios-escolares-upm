<?php

namespace Tests\Feature\Alumno;

use App\Core\Enums\Rol;
use App\Models\Documento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DocumentosTest extends TestCase
{
    use ConDatosDeIngreso, RefreshDatabase;

    private User $aspirante;

    private int $tipoCurp;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->prepararIngreso();
        $this->aspirante = $this->usuarioCon(Rol::Alumno);
        $this->actingAs($this->aspirante)->post(route('alumno.ingreso.store'), $this->datosSolicitud());
        $this->tipoCurp = (int) DB::table('tipos_documento')->where('clave', 'CURP')->value('id');
    }

    private function subir(?User $usuario = null, ?UploadedFile $archivo = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->aspirante)->post(route('alumno.documentos.store'), [
            'tipo_documento_id' => $this->tipoCurp,
            'archivo' => $archivo ?? UploadedFile::fake()->create('curp.pdf', 200, 'application/pdf'),
        ]);
    }

    public function test_sube_un_documento_al_disco_privado_con_sha256(): void
    {
        $this->actingAs($this->aspirante)->get(route('alumno.documentos.index'))->assertOk()->assertSee('Constancia de CURP');

        $this->subir()->assertRedirect(route('alumno.documentos.index'));

        $documento = Documento::query()->sole();
        $this->assertSame('pendiente', $documento->estado);
        $this->assertSame('preregistro', $documento->origen_tipo);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $documento->sha256);
        Storage::disk('local')->assertExists($documento->ruta);
        $this->assertStringStartsWith('documentos/', $documento->ruta);

        $this->actingAs($this->aspirante)->get(route('alumno.documentos.archivo', $documento))->assertOk();
    }

    public function test_rechaza_formato_y_tamano_no_permitidos(): void
    {
        $this->subir(archivo: UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))->assertSessionHasErrors('archivo');
        $this->subir(archivo: UploadedFile::fake()->create('grande.pdf', 6000, 'application/pdf'))->assertSessionHasErrors('archivo');
        $this->assertSame(0, Documento::query()->count());
    }

    public function test_no_sube_dos_veces_el_mismo_documento_mientras_esta_en_revision(): void
    {
        $this->subir();
        $this->subir()->assertSessionHasErrors('archivo');
        $this->assertSame(1, Documento::query()->count());
    }

    public function test_sin_solicitud_no_puede_subir(): void
    {
        $this->subir($this->usuarioCon(Rol::Alumno))->assertForbidden();
    }

    public function test_otro_alumno_no_descarga_el_documento(): void
    {
        $this->subir();
        $documento = Documento::query()->sole();

        $this->actingAs($this->usuarioCon(Rol::Alumno))->get(route('alumno.documentos.archivo', $documento))->assertForbidden();
    }

    public function test_control_escolar_valida_u_observa_y_el_aspirante_lo_ve(): void
    {
        $this->subir();
        $documento = Documento::query()->sole();
        $control = $this->usuarioCon(Rol::ControlEscolar);

        $this->actingAs($control)->get(route('documentos.index'))->assertOk()->assertSee('Juan Pérez Ruiz')->assertSee('Constancia de CURP');
        $this->actingAs($control)->get(route('documentos.archivo', $documento))->assertOk();

        // Observar exige decir qué corregir.
        $this->actingAs($control)->post(route('documentos.verificar', $documento), ['resultado' => 'rechazado'])->assertSessionHasErrors('observacion');

        $this->actingAs($control)->post(route('documentos.verificar', $documento), ['resultado' => 'rechazado', 'observacion' => 'La imagen está borrosa'])
            ->assertSessionHasNoErrors();
        $this->assertSame('rechazado', $documento->fresh()->estado);
        $this->assertDatabaseHas('verificaciones_documento', ['documento_id' => $documento->id, 'resultado' => 'rechazado', 'metodo' => 'manual', 'verificado_por' => $control->id]);

        $this->actingAs($this->aspirante)->get(route('alumno.documentos.index'))->assertSee('La imagen está borrosa')->assertSee('Con observaciones');

        // Con observaciones, puede volver a subirlo; el nuevo queda pendiente.
        $this->subir()->assertSessionHasNoErrors();
        $nuevo = Documento::query()->where('estado', 'pendiente')->sole();
        $this->actingAs($control)->post(route('documentos.verificar', $nuevo), ['resultado' => 'valido'])->assertSessionHasNoErrors();
        $this->assertSame('valido', $nuevo->fresh()->estado);

        // Ya revisado no se vuelve a revisar.
        $this->actingAs($control)->post(route('documentos.verificar', $nuevo), ['resultado' => 'rechazado', 'observacion' => 'x'])->assertSessionHasErrors('resultado');
    }

    public function test_el_alumno_y_la_secretaria_no_verifican(): void
    {
        $this->subir();
        $documento = Documento::query()->sole();

        $this->actingAs($this->aspirante)->post(route('documentos.verificar', $documento), ['resultado' => 'valido'])->assertForbidden();
        // Secretaría académica entra al módulo (emite/revoca) pero no verifica documentos recibidos.
        $this->actingAs($this->usuarioCon(Rol::SecretariaAcademica))->post(route('documentos.verificar', $documento), ['resultado' => 'valido'])->assertForbidden();
        $this->assertSame('pendiente', $documento->fresh()->estado);
    }
}
