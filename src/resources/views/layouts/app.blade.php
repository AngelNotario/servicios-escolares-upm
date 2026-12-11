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
            @php
                $usuario = auth()->user();
                $esAlumnoInscrito = $usuario->persona_id && \Illuminate\Support\Facades\DB::table('alumnos')->where('persona_id', $usuario->persona_id)->exists();
                $ruta = fn (string ...$patrones) => request()->routeIs(...$patrones) ? 'active' : '';
            @endphp
            {{-- Menú por permisos (docs/sistema/15 §2). En pantallas chicas Bootstrap lo colapsa en un desplegable. --}}
            <ul class="navbar-nav me-auto">
                @can('tramites.ver_propios')
                    @if ($esAlumnoInscrito)
                        <li class="nav-item"><a class="nav-link {{ $ruta('alumno.panel') }}" href="{{ route('alumno.panel') }}">Mi trayectoria</a></li>
                        <li class="nav-item"><a class="nav-link {{ $ruta('alumno.historial') }}" href="{{ route('alumno.historial') }}">Historial</a></li>
                        <li class="nav-item"><a class="nav-link {{ $ruta('alumno.reinscripcion.*') }}" href="{{ route('alumno.reinscripcion.index') }}">Reinscripción</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link {{ $ruta('alumno.panel', 'alumno.ingreso.*') }}" href="{{ route('alumno.panel') }}">Mi solicitud</a></li>
                        @can('tramites.crear')
                            <li class="nav-item"><a class="nav-link {{ $ruta('alumno.documentos.*') }}" href="{{ route('alumno.documentos.index') }}">Documentos</a></li>
                        @endcan
                    @endif
                    <li class="nav-item"><a class="nav-link {{ $ruta('alumno.tramites.*') }}" href="{{ route('alumno.tramites.index') }}">Mis trámites</a></li>
                    <li class="nav-item"><a class="nav-link {{ $ruta('oferta') }}" href="{{ route('oferta') }}">{{ $esAlumnoInscrito ? 'Formatos' : 'Convocatorias' }}</a></li>
                    <li class="nav-item"><a class="nav-link {{ $ruta('alumno.perfil') }}" href="{{ route('alumno.perfil') }}">Perfil</a></li>
                @endcan

                @can('calificaciones.capturar')
                    <li class="nav-item"><a class="nav-link {{ $ruta('academico.*') }}" href="{{ route('academico.index') }}">Mis grupos</a></li>
                @endcan

                @if ($usuario->can('tramites.ver_todos') && ! $usuario->can('catalogos.administrar'))
                    <li class="nav-item"><a class="nav-link {{ $ruta('inicio') }}" href="{{ route('inicio') }}">{{ $usuario->can('tramites.tomar_revision') ? 'Bandeja de trabajo' : 'Validación académica' }}</a></li>
                @endif
                @canany(['tramites.tomar_revision', 'tramites.validar', 'documentos.verificar', 'documentos.emitir', 'calificaciones.ver'])
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ $ruta('validacion.*', 'documentos.*', 'academico.*') }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Gestión escolar</a>
                        <ul class="dropdown-menu">
                            @canany(['tramites.tomar_revision', 'tramites.validar'])
                                <li><a class="dropdown-item" href="{{ route('validacion.index') }}">Bandeja de trámites</a></li>
                            @endcanany
                            @can('tramites.capturar_presencial')
                                <li><a class="dropdown-item" href="{{ route('validacion.presencial.create') }}">Solicitud en ventanilla</a></li>
                            @endcan
                            @canany(['documentos.verificar', 'documentos.emitir', 'documentos.revocar'])
                                <li><a class="dropdown-item" href="{{ route('documentos.index') }}">Revisión de documentos</a></li>
                                <li><a class="dropdown-item" href="{{ route('documentos.emitidos') }}">Documentos emitidos</a></li>
                            @endcanany
                            @can('calificaciones.ver')
                                <li><a class="dropdown-item" href="{{ route('academico.index') }}">Académico</a></li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @canany(['catalogos.administrar', 'indicadores.ver', 'bitacoras.ver'])
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ $ruta('admin.*', 'indicadores.*', 'seguridad.*') }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Administración</a>
                        <ul class="dropdown-menu">
                            @can('catalogos.administrar')
                                <li><a class="dropdown-item" href="{{ route('admin.panel') }}">Configuración</a></li>
                            @endcan
                            @can('indicadores.ver')
                                <li><a class="dropdown-item" href="{{ route('indicadores.index') }}">Indicadores</a></li>
                            @endcan
                            @can('bitacoras.ver')
                                <li><a class="dropdown-item" href="{{ route('seguridad.bitacora') }}">Bitácora</a></li>
                            @endcan
                            @can('documentos.revocar')
                                @cannot('documentos.emitir')
                                    <li><a class="dropdown-item" href="{{ route('documentos.emitidos') }}">Documentos emitidos</a></li>
                                @endcannot
                            @endcan
                        </ul>
                    </li>
                @endcanany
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
