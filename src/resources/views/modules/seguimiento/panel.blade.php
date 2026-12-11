@extends('layouts.app')

@section('titulo', $alumno ? 'Mi trayectoria' : 'Mi solicitud')

@section('contenido')
    <x-encabezado-modulo seccion="Portal del alumno" :titulo="$alumno ? 'Mi trayectoria' : 'Mi solicitud'">
        Hola, {{ $persona?->nombres ?? auth()->user()->name }}. {{ $alumno ? 'Tus trámites y tu avance académico.' : 'Tu solicitud de ingreso, tus documentos y tus trámites.' }}
    </x-encabezado-modulo>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($pendientesDeInformacion > 0)
        <div class="alert alert-warning">
            <strong>Servicios Escolares te pidió información.</strong>
            Tienes {{ $pendientesDeInformacion }} {{ $pendientesDeInformacion === 1 ? 'trámite' : 'trámites' }} esperando tu respuesta;
            revisa <a href="{{ route('alumno.tramites.index') }}">Mis trámites</a>.
        </div>
    @endif

    <div class="row g-4">
        @if ($alumno)
            @php($avance = $alumno->total_creditos > 0 ? min(100, round(100 * $alumno->creditos_acumulados / $alumno->total_creditos)) : null)
            <div class="col-12">
                <section class="card"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="small text-body-secondary">Matrícula <span class="folio">{{ $alumno->matricula }}</span> · {{ $alumno->cuatrimestre_actual }}.º cuatrimestre</div>
                        <h2 class="h5 mb-1">{{ $alumno->carrera }}</h2>
                        <div class="small">Situación: <strong>{{ ucfirst(str_replace('_', ' ', $alumno->situacion_academica)) }}</strong>
                            · créditos {{ rtrim(rtrim($alumno->creditos_acumulados, '0'), '.') ?: '0' }}@if ($avance !== null) ({{ $avance }} % del plan)@endif</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('alumno.historial') }}" class="btn btn-outline-primary btn-sm">Historial y calificaciones</a>
                        <a href="{{ route('alumno.reinscripcion.index') }}" class="btn btn-outline-primary btn-sm">Reinscripción</a>
                        @can('tramites.crear')
                            <form method="POST" action="{{ route('alumno.constancias.store') }}">
                                @csrf
                                <button class="btn btn-primary btn-sm">Solicitar constancia de estudios</button>
                            </form>
                        @endcan
                    </div>
                </div></section>
                @if ($alumno->inscripcion_condicionada ?? false)
                    <div class="alert alert-warning mt-3 mb-0">Tu inscripción es <strong>condicionada</strong>: entrega tu certificado de bachillerato en Servicios Escolares a más tardar el {{ \Illuminate\Support\Carbon::parse($alumno->certificado_limite)->format('d/m/Y') }}.</div>
                @endif
            </div>
        @endif
        @unless ($alumno)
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
                        <p class="text-body-secondary mb-0">No hay una convocatoria de ingreso abierta en este momento. <a href="{{ route('oferta') }}">Ver oferta y convocatorias</a>.</p>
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

        @endunless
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
