@extends('layouts.guest')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h2 class="h5 mb-3">Iniciar sesión</h2>

    @if (app(\App\Services\Instalacion::class)->pendiente())
        <div class="alert alert-info small">
            El sistema aún no tiene administrador.
            <a href="{{ route('instalacion') }}" class="alert-link">Configurarlo ahora</a>.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Correo institucional</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Contraseña</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="form-control @error('password') is-invalid @enderror">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3 form-check">
            <input id="remember" type="checkbox" name="remember" class="form-check-input">
            <label for="remember" class="form-check-label">Mantener la sesión</label>
        </div>

        <button type="submit" class="btn btn-primary w-100">Entrar</button>
    </form>

    <div class="text-center mt-3">
        <a href="{{ route('password.request') }}" class="small">¿Olvidaste tu contraseña?</a>
    </div>
@endsection
