<?php

namespace Tests\Feature\Administracion;

use App\Core\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Alumno\ConDatosDeIngreso;
use Tests\TestCase;

class OfertaYNavegacionTest extends TestCase
{
    use ConDatosDeIngreso, RefreshDatabase;

    public function test_la_oferta_es_publica_y_sale_de_los_catalogos(): void
    {
        $this->prepararIngreso();
        DB::table('carreras')->where('id', $this->ingreso['carrera'])->update(['salida_tsu' => 'TSU de prueba', 'url_oficial' => 'https://ejemplo.test/programa']);
        DB::table('carreras')->insert(['clave' => 'OCULTA', 'nombre' => 'Programa no disponible', 'nivel' => 'licenciatura', 'activa' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('formatos_enlaces')->insert([
            ['clave' => 'F-01', 'nombre' => 'Formato vigente', 'tipo' => 'formato', 'categoria' => 'Servicios Escolares', 'url' => 'https://ejemplo.test/f1.docx', 'activo' => true, 'vigente_hasta' => null, 'orden' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'F-02', 'nombre' => 'Formato vencido', 'tipo' => 'formato', 'categoria' => 'Servicios Escolares', 'url' => 'https://ejemplo.test/f2.docx', 'activo' => true, 'vigente_hasta' => '2020-01-01', 'orden' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'F-03', 'nombre' => 'Enlace inactivo', 'tipo' => 'enlace', 'categoria' => 'Titulación', 'url' => 'https://ejemplo.test/x', 'activo' => false, 'vigente_hasta' => null, 'orden' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->get(route('oferta'))->assertOk()
            ->assertSee('Ingeniería de prueba')->assertSee('TSU de prueba')->assertSee('Escolarizada')
            ->assertDontSee('Programa no disponible')
            ->assertSee('Convocatoria de prueba')->assertSee('Recepción abierta')->assertSee('Constancia de CURP')
            ->assertSee('Formato vigente')->assertDontSee('Formato vencido')->assertDontSee('Enlace inactivo');
        $this->get(route('portada'))->assertOk()->assertSee(route('oferta'), false);
    }

    public function test_la_solicitud_solo_ofrece_programas_con_modalidad(): void
    {
        $this->prepararIngreso();
        DB::table('carreras')->insert(['clave' => 'SINMOD', 'nombre' => 'Programa sin modalidad', 'nivel' => 'licenciatura', 'activa' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->usuarioCon(Rol::Alumno))->get(route('alumno.ingreso.create'))
            ->assertOk()->assertSee('Ingeniería de prueba')->assertDontSee('Programa sin modalidad');
    }

    public function test_cada_perfil_llega_a_su_inicio_y_ve_su_menu(): void
    {
        $control = $this->usuarioCon(Rol::ControlEscolar);
        $this->actingAs($control)->get(route('inicio'))->assertOk()
            ->assertSee('Bandeja de trabajo')->assertSee('Gestión escolar')->assertSee('Revisión de documentos')->assertDontSee('Configuración');

        $this->actingAs($this->usuarioCon(Rol::SecretariaAcademica))->get(route('inicio'))->assertOk()
            ->assertSee('Validación académica')->assertDontSee('Bandeja de trabajo');

        $aspirante = $this->usuarioCon(Rol::Alumno);
        $this->actingAs($aspirante)->get(route('alumno.panel'))->assertOk()
            ->assertSee('Mi solicitud')->assertSee('Convocatorias')->assertDontSee('Mi trayectoria');

        $admin = $this->usuarioCon(Rol::Admin);
        $this->actingAs($admin)->get(route('admin.panel'))->assertOk()
            ->assertSee('Administración')->assertSee('Bitácora')->assertDontSee('Gestión escolar');
    }

    public function test_la_bandeja_muestra_los_tramites_por_atender(): void
    {
        $this->prepararIngreso();
        $this->actingAs($this->usuarioCon(Rol::Alumno))->post(route('alumno.ingreso.store'), $this->datosSolicitud());
        $folio = DB::table('tramites')->value('folio');

        $this->actingAs($this->usuarioCon(Rol::ControlEscolar))->get(route('inicio'))
            ->assertOk()->assertSee($folio)->assertSee('Recibido');
    }
}
