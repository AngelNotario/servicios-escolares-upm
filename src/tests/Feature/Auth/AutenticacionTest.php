<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_es_publica_y_el_inicio_pide_sesion(): void
    {
        $this->get('/')->assertOk()->assertSee(route('login'), false);
        $this->get('/inicio')->assertRedirect(route('login'));
    }

    public function test_la_pantalla_de_login_se_muestra(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_un_usuario_inicia_sesion_y_llega_a_inicio(): void
    {
        $usuario = User::factory()->create(['password' => 'secreta-123']);

        $this->post(route('login'), ['email' => $usuario->email, 'password' => 'secreta-123'])
            ->assertRedirect('/inicio');

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_contrasena_incorrecta_no_entra(): void
    {
        $usuario = User::factory()->create(['password' => 'secreta-123']);

        $this->post(route('login'), ['email' => $usuario->email, 'password' => 'otra'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_no_hay_registro_publico(): void
    {
        $this->assertFalse(Route::has('register'));
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
