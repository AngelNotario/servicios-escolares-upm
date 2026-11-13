@extends('layouts.guest')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
    <h2 class="h5 mb-2">Recuperar contraseña</h2>
    <p class="text-body-secondary small">Te enviaremos un enlace a tu correo institucional.</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Correo institucional</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-100">Enviar enlace</button>
    </form>

    <div class="text-center mt-3">
        <a href="{{ route('login') }}" class="small">Volver a iniciar sesión</a>
    </div>
@endsection
