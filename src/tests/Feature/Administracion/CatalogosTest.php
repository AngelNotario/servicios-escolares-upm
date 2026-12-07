<?php

namespace Tests\Feature\Administracion;

use App\Core\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->usuarioCon(Rol::Admin);
        $t = now();
        DB::table('modalidades')->insert([
            ['clave' => 'escolarizada', 'nombre' => 'Escolarizada', 'created_at' => $t, 'updated_at' => $t],
            ['clave' => 'mixta', 'nombre' => 'Mixta', 'created_at' => $t, 'updated_at' => $t],
        ]);
    }

    public function test_el_administrador_entra_a_configuracion_y_ve_cada_catalogo(): void
    {
        $this->actingAs($this->admin)->get(route('inicio'))->assertRedirect(route('admin.panel'));
        $this->actingAs($this->admin)->get(route('admin.panel'))->assertOk()->assertSee('Configuración')->assertSee('Programas educativos');

        foreach (['programas', 'modalidades', 'periodos', 'convocatorias', 'tipos-documento', 'formatos', 'parametros'] as $catalogo) {
            $this->actingAs($this->admin)->get(route('admin.catalogos.index', $catalogo))->assertOk();
        }
        $this->actingAs($this->admin)->get('/admin/inexistente')->assertNotFound();
    }

    public function test_alta_y_edicion_de_programa_con_modalidades_y_bitacora(): void
    {
        $escolarizada = DB::table('modalidades')->where('clave', 'escolarizada')->value('id');
        $mixta = DB::table('modalidades')->where('clave', 'mixta')->value('id');

        $this->actingAs($this->admin)->post(route('admin.catalogos.store', 'programas'), [
            'clave' => 'PRB', 'nombre' => 'Ingeniería de prueba', 'nivel' => 'ingenieria', 'salida_tsu' => 'TSU de prueba',
            'modalidades' => [$escolarizada], 'activa' => '1',
        ])->assertRedirect(route('admin.catalogos.index', 'programas'));

        $programa = DB::table('carreras')->where('clave', 'PRB')->first();
        $this->assertSame('TSU de prueba', $programa->salida_tsu);
        $this->assertSame([(int) $escolarizada], DB::table('carrera_modalidad')->where('carrera_id', $programa->id)->pluck('modalidad_id')->map(fn ($v) => (int) $v)->all());
        $this->assertDatabaseHas('bitacora_cambios', ['entidad' => 'carreras', 'entidad_id' => $programa->id, 'operacion' => 'crear', 'usuario_id' => $this->admin->id]);

        $this->actingAs($this->admin)->get(route('admin.catalogos.edit', ['programas', $programa->id]))->assertOk()->assertSee('Ingeniería de prueba');
        $this->actingAs($this->admin)->put(route('admin.catalogos.update', ['programas', $programa->id]), [
            'clave' => 'PRB', 'nombre' => 'Ingeniería renombrada', 'nivel' => 'ingenieria', 'modalidades' => [$mixta], 'activa' => '0',
        ])->assertRedirect();

        $programa = DB::table('carreras')->where('id', $programa->id)->first();
        $this->assertSame('Ingeniería renombrada', $programa->nombre);
        $this->assertFalse((bool) $programa->activa);
        $this->assertSame([(int) $mixta], DB::table('carrera_modalidad')->where('carrera_id', $programa->id)->pluck('modalidad_id')->map(fn ($v) => (int) $v)->all());

        $cambio = DB::table('bitacora_cambios')->where('entidad', 'carreras')->where('operacion', 'actualizar')->sole();
        $cambios = json_decode($cambio->cambios, true);
        $this->assertEquals(['anterior' => 'Ingeniería de prueba', 'nuevo' => 'Ingeniería renombrada'], $cambios['nombre']); // jsonb no conserva el orden de llaves
        $this->assertEquals(['anterior' => 'Escolarizada', 'nuevo' => 'Mixta'], $cambios['modalidades']);
        $this->assertArrayNotHasKey('clave', $cambios); // lo que no cambió no se registra
    }

    public function test_validaciones(): void
    {
        DB::table('carreras')->insert(['clave' => 'DUP', 'nombre' => 'Existente', 'nivel' => 'ingenieria', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->admin)->post(route('admin.catalogos.store', 'programas'), ['clave' => 'DUP', 'nombre' => '', 'nivel' => 'otro'])
            ->assertSessionHasErrors(['clave', 'nombre', 'nivel']);
        $this->actingAs($this->admin)->post(route('admin.catalogos.store', 'formatos'), ['nombre' => 'Mal', 'tipo' => 'formato', 'url' => 'javascript:alert(1)', 'orden' => 0])
            ->assertSessionHasErrors('url');
        $this->actingAs($this->admin)->post(route('admin.catalogos.store', 'periodos'), ['clave' => 'P1', 'nombre' => 'P', 'fecha_inicio' => '2027-05-01', 'fecha_fin' => '2027-01-01', 'estado' => 'planeado'])
            ->assertSessionHasErrors('fecha_fin');
    }

    public function test_parametros_solo_se_editan_y_el_valor_se_valida_por_tipo(): void
    {
        DB::table('parametros_academicos')->insert(['clave' => 'calificacion_minima_aprobatoria', 'tipo' => 'decimal', 'valor' => null, 'descripcion' => 'Mínima', 'confirmado' => false, 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('parametros_academicos')->value('id');

        $this->actingAs($this->admin)->get(route('admin.catalogos.create', 'parametros'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.catalogos.store', 'parametros'), ['valor' => '1'])->assertForbidden();

        $this->actingAs($this->admin)->put(route('admin.catalogos.update', ['parametros', $id]), ['valor' => 'seis', 'confirmado' => '1'])
            ->assertSessionHasErrors('valor');
        $this->actingAs($this->admin)->put(route('admin.catalogos.update', ['parametros', $id]), ['valor' => '7', 'confirmado' => '1', 'fuente' => 'Oficio SE-01/2027', 'clave' => 'otra'])
            ->assertSessionHasNoErrors();

        $parametro = DB::table('parametros_academicos')->where('id', $id)->first();
        $this->assertSame('7', $parametro->valor);
        $this->assertTrue((bool) $parametro->confirmado);
        $this->assertSame('calificacion_minima_aprobatoria', $parametro->clave); // solo lectura
    }

    public function test_solo_el_administrador_configura(): void
    {
        foreach ([Rol::ControlEscolar, Rol::SecretariaAcademica, Rol::Alumno, Rol::Docente] as $rol) {
            $usuario = $this->usuarioCon($rol);
            $this->actingAs($usuario)->get(route('admin.panel'))->assertForbidden();
            $this->actingAs($usuario)->post(route('admin.catalogos.store', 'modalidades'), ['clave' => 'x', 'nombre' => 'X'])->assertForbidden();
        }
    }
}
