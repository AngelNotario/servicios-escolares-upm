@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <h1 class="h3 mb-4">Hola, {{ auth()->user()->name }}</h1>

    <div class="row g-3">
        @canany(['tramites.tomar_revision', 'tramites.validar'])
            <div class="col-md-4">
                <a href="{{ route('validacion.index') }}" class="card h-100 text-decoration-none">
                    <div class="card-body">
                        <h2 class="h5 card-title">Validación académica</h2>
                        <p class="card-text text-body-secondary">Revisar expedientes y resolver trámites.</p>
                    </div>
                </a>
            </div>
        @endcanany
        @canany(['documentos.verificar', 'documentos.emitir', 'documentos.revocar'])
            <div class="col-md-4">
                <a href="{{ route('documentos.index') }}" class="card h-100 text-decoration-none">
                    <div class="card-body">
                        <h2 class="h5 card-title">Documentos</h2>
                        <p class="card-text text-body-secondary">Verificar documentos recibidos y emitir constancias.</p>
                    </div>
                </a>
            </div>
        @endcanany
        @can('indicadores.ver')
            <div class="col-md-4">
                <a href="{{ route('indicadores.index') }}" class="card h-100 text-decoration-none">
                    <div class="card-body">
                        <h2 class="h5 card-title">Indicadores</h2>
                        <p class="card-text text-body-secondary">Tablero de métricas del área.</p>
                    </div>
                </a>
            </div>
        @endcan
    </div>

    @if (auth()->user()->getAllPermissions()->isEmpty())
        <div class="alert alert-warning mt-4">Tu cuenta aún no tiene un rol asignado. Contacta al administrador.</div>
    @endif
@endsection
