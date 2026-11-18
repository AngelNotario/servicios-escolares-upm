<?php

namespace Tests\Feature;

use App\Core\Enums\Rol;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InstalacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Responsable DII',
            'email' => 'admin@upm.test',
            'password' => 'ContrasenaSegura2026',
            'password_confirmation' => 'ContrasenaSegura2026',
        ], $cambios);
    }

    public function test_sin_administrador_se_crea_desde_el_navegador(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('aún no tiene administrador');
        $this->get(route('instalacion'))->assertOk()->assertSee('Crear administrador');

        $this->post(route('instalacion'), $this->datos())->assertRedirect(route('inicio'));

        $admin = User::query()->where('email', 'admin@upm.test')->sole();
        $this->assertTrue($admin->hasRole(Rol::Admin->value));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_con_administrador_la_pantalla_ya_no_existe(): void
    {
        $this->usuarioCon(Rol::Admin);

        $this->get(route('login'))->assertOk()->assertDontSee('aún no tiene administrador');
        $this->get(route('instalacion'))->assertNotFound();
        $this->post(route('instalacion'), $this->datos())->assertNotFound();
        $this->assertSame(0, User::query()->where('email', 'admin@upm.test')->count());
    }

    public function test_valida_la_contrasena(): void
    {
        $this->post(route('instalacion'), $this->datos(['password' => 'corta', 'password_confirmation' => 'corta']))
            ->assertSessionHasErrors('password');
        $this->assertSame(0, User::query()->count());
    }

    public function test_se_puede_desactivar(): void
    {
        config(['escolares.instalacion_web' => false]);
        $this->get(route('instalacion'))->assertNotFound();
    }

    public function test_la_migracion_de_datos_base_es_idempotente(): void
    {
        $migracion = require database_path('migrations/2026_11_18_100000_datos_base_del_sistema.php');
        $this->app->detectEnvironment(fn () => 'staging'); // fuera de pruebas sí corre
        $migracion->up();
        $migracion->up();

        $this->assertDatabaseHas('roles', ['name' => Rol::Admin->value]);
        $this->assertDatabaseHas('modalidades', ['clave' => 'escolarizada']);
        $this->assertSame(1, DB::table('modalidades')->where('clave', 'escolarizada')->count());
    }
}
