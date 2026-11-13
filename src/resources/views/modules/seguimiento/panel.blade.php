@extends('layouts.app')

@section('titulo', 'Mi panel')

@section('contenido')
    <h1 class="h3 mb-4">Hola, {{ $persona?->nombres ?? auth()->user()->name }}</h1>

    @if ($pendientesDeInformacion > 0)
        <div class="alert alert-warning">
            <strong>Servicios Escolares te pidió información.</strong>
            Tienes {{ $pendientesDeInformacion }} {{ $pendientesDeInformacion === 1 ? 'trámite' : 'trámites' }} esperando tu respuesta;
            revisa <a href="{{ route('alumno.tramites.index') }}">Mis trámites</a>.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Solicitud de ingreso</h2>
                    @if ($preregistro)
                        <p class="mb-1">Folio <span class="folio fw-semibold">{{ $preregistro->folio }}</span> · {{ $preregistro->etiquetaEstado() }}</p>
                        <p class="text-body-secondary small mb-3">{{ $preregistro->carrera->nombre }} · {{ $preregistro->modalidad->nombre }}</p>
                        @php($tramite = $preregistro->tramite())
                        @if ($tramite)
                            <a href="{{ route('alumno.tramites.show', $tramite) }}" class="btn btn-outline-primary btn-sm">Ver seguimiento</a>
                        @endif
                    @elseif ($convocatoria)
                        <p class="text-body-secondary">La convocatoria <strong>{{ $convocatoria->nombre }}</strong> está abierta.</p>
                        @can('tramites.crear')
                            <a href="{{ route('alumno.ingreso.create') }}" class="btn btn-primary btn-sm">Llenar mi solicitud</a>
                        @endcan
                    @else
                        <p class="text-body-secondary mb-0">No hay una convocatoria de ingreso abierta en este momento.</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Documentos</h2>
                    @if ($preregistro)
                        <p class="mb-3">
                            <span class="badge text-bg-secondary">{{ $documentos['pendiente'] ?? 0 }} pendientes</span>
                            <span class="badge text-bg-success">{{ $documentos['valido'] ?? 0 }} validados</span>
                            <span class="badge text-bg-danger">{{ $documentos['rechazado'] ?? 0 }} con observaciones</span>
                        </p>
                        <a href="{{ route('alumno.documentos.index') }}" class="btn btn-outline-primary btn-sm">Subir o revisar documentos</a>
                    @else
                        <p class="text-body-secondary mb-0">Podrás subir tus documentos después de enviar tu solicitud.</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 mb-0">Trámites recientes</h2>
                        <a href="{{ route('alumno.tramites.index') }}" class="small">Ver todos</a>
                    </div>
                    @include('modules.seguimiento.partials.tabla-tramites', ['tramites' => $tramites])
                </div>
            </section>
        </div>
    </div>
@endsection
