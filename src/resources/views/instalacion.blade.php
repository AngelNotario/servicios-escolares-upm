@extends('layouts.guest')

@section('titulo', 'Configuración inicial')

@section('contenido')
    <h2 class="h5 mb-1">Configuración inicial</h2>
    <p class="small text-body-secondary">Crea la cuenta del administrador del sistema. Esta pantalla solo aparece mientras no exista ninguno.</p>

    <form method="POST" action="{{ route('instalacion') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Nombre</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Correo institucional</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Contraseña</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" aria-describedby="password-ayuda"
                   class="form-control @error('password') is-invalid @enderror">
            <div id="password-ayuda" class="form-text">Mínimo 12 caracteres, con letras y números.</div>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary w-100">Crear administrador</button>
    </form>
@endsection
