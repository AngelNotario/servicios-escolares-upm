<?php

namespace Tests\Feature\Seguridad;

use App\Core\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matriz de acceso a los módulos de back-office según docs/06-roles-permisos.md.
 */
class AccesoPorRolTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{Rol, string, int}>
     */
    public static function matriz(): array
    {
        $esperado = [
            'alumno' => ['validacion' => 403, 'documentos' => 403, 'indicadores' => 403],
            'control_escolar' => ['validacion' => 200, 'documentos' => 200, 'indicadores' => 200],
            'secretaria_academica' => ['validacion' => 200, 'documentos' => 200, 'indicadores' => 200],
            'admin' => ['validacion' => 403, 'documentos' => 200, 'indicadores' => 200],
        ];

        $casos = [];
        foreach ($esperado as $rol => $rutas) {
            foreach ($rutas as $ruta => $status) {
                $casos["{$rol} → /{$ruta}"] = [Rol::from($rol), "/{$ruta}", $status];
            }
        }

        return $casos;
    }

    #[DataProvider('matriz')]
    public function test_acceso_a_modulos_segun_rol(Rol $rol, string $ruta, int $status): void
    {
        $this->actingAs($this->usuarioCon($rol))->get($ruta)->assertStatus($status);
    }

    public function test_invitado_es_enviado_al_login(): void
    {
        $this->get('/validacion')->assertRedirect(route('login'));
    }

    public function test_el_menu_solo_muestra_lo_permitido(): void
    {
        // El alumno va a su portal: ve su menú y no el del personal.
        $this->actingAs($this->usuarioCon(Rol::Alumno))
            ->get(route('alumno.panel'))
            ->assertOk()
            ->assertSee('Mis trámites')
            ->assertDontSee('Validación');

        $this->actingAs($this->usuarioCon(Rol::ControlEscolar))
            ->get('/inicio')
            ->assertOk()
            ->assertSee('Validación académica')
            ->assertDontSee('Mis trámites');
    }
}
