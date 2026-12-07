<?php

namespace Tests\Feature\Academico;

use App\Core\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndicadoresYBitacoraTest extends TestCase
{
    use ConDatosAcademicos, RefreshDatabase;

    public function test_tablero_con_datos_reales(): void
    {
        $this->prepararAcademico('10', '6');

        foreach ([Rol::ControlEscolar, Rol::SecretariaAcademica, Rol::Admin] as $rol) {
            $this->actingAs($this->usuarioCon($rol))->get(route('indicadores.index'))
                ->assertOk()->assertSee('Panel de indicadores')->assertSee('Trámites por estado')->assertSee('T0001');
        }
        $this->actingAs($this->alumnoUsuario)->get(route('indicadores.index'))->assertForbidden();
        $this->actingAs($this->docente)->get(route('indicadores.index'))->assertForbidden();
    }

    public function test_tablero_vacio_no_falla(): void
    {
        $this->actingAs($this->usuarioCon(Rol::ControlEscolar))->get(route('indicadores.index'))
            ->assertOk()->assertSee('Sin alumnos registrados')->assertSee('Sin alertas abiertas');
    }

    public function test_la_bitacora_la_consulta_el_administrador(): void
    {
        $this->prepararAcademico('10', '6');
        $this->actingAs($this->docente)->from(route('academico.index'))
            ->post(route('academico.calificar', $this->inscripciones[0]), ['calificacion' => 9]);

        $admin = $this->usuarioCon(Rol::Admin);
        $this->actingAs($admin)->get(route('seguridad.bitacora'))
            ->assertOk()->assertSee('inscripciones_materia')->assertSee($this->docente->name)->assertSee('Captura de calificación ordinaria');
        $this->actingAs($admin)->get(route('seguridad.bitacora', ['entidad' => 'alumnos']))
            ->assertOk()->assertDontSee('Captura de calificación ordinaria');

        $this->actingAs($this->usuarioCon(Rol::ControlEscolar))->get(route('seguridad.bitacora'))->assertForbidden();
        $this->actingAs($this->docente)->get(route('seguridad.bitacora'))->assertForbidden();
    }
}
