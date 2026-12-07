<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Inicio') · {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary @yield('clase_body')">
<a class="visually-hidden-focusable" href="#contenido">Saltar al contenido</a>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('inicio') }}">Servicios Escolares</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                aria-controls="menu" aria-expanded="false" aria-label="Mostrar menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                @can('tramites.ver_propios')
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('alumno.panel')) active @endif" href="{{ route('alumno.panel') }}">Mi panel</a></li>
                    @can('tramites.crear')
                        <li class="nav-item"><a class="nav-link @if(request()->routeIs('alumno.ingreso.*')) active @endif" href="{{ route('alumno.ingreso.create') }}">Solicitud</a></li>
                        <li class="nav-item"><a class="nav-link @if(request()->routeIs('alumno.documentos.*')) active @endif" href="{{ route('alumno.documentos.index') }}">Mis documentos</a></li>
                    @endcan
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('alumno.tramites.*')) active @endif" href="{{ route('alumno.tramites.index') }}">Mis trámites</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('alumno.historial')) active @endif" href="{{ route('alumno.historial') }}">Historial</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('alumno.perfil')) active @endif" href="{{ route('alumno.perfil') }}">Perfil</a></li>
                @endcan
                @canany(['tramites.tomar_revision', 'tramites.validar'])
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('validacion.*')) active @endif" href="{{ route('validacion.index') }}">Validación</a></li>
                @endcanany
                @canany(['documentos.verificar', 'documentos.emitir', 'documentos.revocar'])
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('documentos.*')) active @endif" href="{{ route('documentos.index') }}">Documentos</a></li>
                @endcanany
                @canany(['calificaciones.capturar', 'calificaciones.ver'])
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('academico.*')) active @endif" href="{{ route('academico.index') }}">Académico</a></li>
                @endcanany
                @can('indicadores.ver')
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('indicadores.*')) active @endif" href="{{ route('indicadores.index') }}">Indicadores</a></li>
                @endcan
                @can('bitacoras.ver')
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('seguridad.*')) active @endif" href="{{ route('seguridad.bitacora') }}">Bitácora</a></li>
                @endcan
            </ul>
            <div class="d-flex align-items-center gap-3 text-white">
                <span class="small">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light">Cerrar sesión</button>
                </form>
            </div>
        </div>
    </div>
</nav>

<main id="contenido" class="container pb-5">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('solicitud')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @yield('contenido')
</main>
@stack('scripts')
</body>
</html>
