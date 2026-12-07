@extends('layouts.app')

@section('titulo', 'Configuración')

@section('contenido')
    <x-encabezado-modulo seccion="Administración" titulo="Configuración">
        Catálogos, periodos, convocatorias y parámetros. Lo que cambia por ciclo escolar se edita aquí, sin tocar código.
    </x-encabezado-modulo>

    <div class="alert alert-info small">
        <strong>Diseño provisional.</strong> Los datos iniciales salen del sitio público de la UPM y pueden cambiar cuando
        Servicios Escolares confirme sus procesos. Cada cambio queda en la <a href="{{ route('seguridad.bitacora') }}">bitácora</a>.
    </div>

    @if ($parametrosPendientes > 0 || $programasSinModalidad > 0 || ! $convocatoriaAbierta)
        <section class="card border-warning mb-4"><div class="card-body">
            <h2 class="h6">Pendientes de configurar</h2>
            <ul class="mb-0 small">
                @if (! $convocatoriaAbierta)
                    <li>No hay una <a href="{{ route('admin.catalogos.index', 'convocatorias') }}">convocatoria</a> abierta hoy: los aspirantes no pueden enviar solicitudes.</li>
                @endif
                @if ($programasSinModalidad > 0)
                    <li>{{ $programasSinModalidad }} {{ $programasSinModalidad === 1 ? 'programa disponible no tiene' : 'programas disponibles no tienen' }} modalidades: no aparecen en la solicitud. <a href="{{ route('admin.catalogos.index', 'programas') }}">Revisar programas</a>.</li>
                @endif
                @if ($parametrosPendientes > 0)
                    <li>{{ $parametrosPendientes }} parámetros académicos sin valor; las funciones que los usan siguen deshabilitadas. <a href="{{ route('admin.catalogos.index', 'parametros') }}">Revisar parámetros</a>.</li>
                @endif
            </ul>
        </div></section>
    @endif

    <div class="row g-3">
        @foreach ($resumen as $item)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('admin.catalogos.index', $item['slug']) }}" class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h2 class="h6 mb-1">{{ $item['titulo'] }}</h2>
                            <span class="badge text-bg-light">{{ $item['total'] }}</span>
                        </div>
                        <p class="small text-body-secondary mb-0">{{ $item['descripcion'] }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
