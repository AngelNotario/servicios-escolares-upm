<?php

namespace App\Http\Controllers;

use App\Services\Instalacion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Primera configuración del sistema desde el navegador: crea el administrador inicial.
 */
class InstalacionController extends Controller
{
    public function create(Instalacion $instalacion): View
    {
        abort_unless($instalacion->pendiente(), 404);

        return view('instalacion');
    }

    public function store(Request $request, Instalacion $instalacion): RedirectResponse
    {
        abort_unless($instalacion->pendiente(), 404);

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ], [], ['name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña']);

        $usuario = $instalacion->crearAdministrador($datos['name'], $datos['email'], $datos['password']);

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('inicio')->with('status', 'Listo: ya eres el administrador del sistema.');
    }
}
