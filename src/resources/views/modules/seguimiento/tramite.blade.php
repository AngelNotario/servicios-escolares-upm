@extends('layouts.app')

@section('titulo', 'Trámite '.$tramite->folio)

@section('contenido')
    @php
        $zona = config('escolares.zona_horaria');
        $estado = $tramite->estado;
        $indiceActual = match ($estado) {
            \App\Core\Enums\EstadoTramite::Recibido => 0,
            \App\Core\Enums\EstadoTramite::EnRevision, \App\Core\Enums\EstadoTramite::EsperaInformacion => 1,
            \App\Core\Enums\EstadoTramite::ListoParaEntrega => 2,
            \App\Core\Enums\EstadoTramite::Entregado => 3,
            default => null,
        };
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <a href="{{ route('alumno.tramites.index') }}" class="small no-imprimir">← Mis trámites</a>
            <h1 class="h3 mb-1">{{ $tramite->tipo->nombre }}</h1>
            <p class="mb-0">Folio <span class="folio fw-semibold">{{ $tramite->folio }}</span> ·
                <span class="badge text-bg-{{ $estado->color() }}">{{ $estado->etiqueta() }}</span></p>
        </div>
        <div class="d-flex gap-2">
            @if ($documentoEmitido)
                <a href="{{ route('alumno.tramites.documento', $tramite) }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener">Descargar constancia (PDF)</a>
            @endif
            <a href="{{ route('alumno.tramites.comprobante', $tramite) }}" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">Comprobante para imprimir</a>
        </div>
    </div>

    @if ($indiceActual !== null)
        <ol class="pasos mb-4" aria-label="Avance del trámite">
            @foreach ($pasos as $i => $paso)
                <li @class(['hecho' => $i < $indiceActual, 'actual' => $i === $indiceActual]) @if ($i === $indiceActual) aria-current="step" @endif>
                    {{ $paso->etiqueta() }}
                </li>
            @endforeach
        </ol>
    @else
        <div class="alert alert-{{ $estado->color() }}">Este trámite está <strong>{{ strtolower($estado->etiqueta()) }}</strong>.</div>
    @endif

    @if ($tramite->vence_el && in_array($estado, [\App\Core\Enums\EstadoTramite::Recibido, \App\Core\Enums\EstadoTramite::EnRevision], true))
        <p class="small text-body-secondary">Servicios Escolares atiende este trámite a más tardar el {{ $tramite->vence_el->format('d/m/Y') }} (días hábiles).</p>
    @endif

    @if ($motivoPendiente !== null)
        <section class="card border-warning mb-4">
            <div class="card-body">
                <h2 class="h5">Servicios Escolares necesita información</h2>
                <p class="mb-3"><strong>Qué falta:</strong> {{ $motivoPendiente }}</p>
                @if ($tramite->vence_el)
                    <p class="small mb-3">Responde a más tardar el <strong>{{ $tramite->vence_el->format('d/m/Y') }}</strong>.</p>
                @endif
                @can('tramites.completar_informacion')
                    <form method="POST" action="{{ route('alumno.tramites.completar', $tramite) }}">
                        @csrf
                        <label for="respuesta" class="form-label">Tu respuesta <span class="text-danger">*</span></label>
                        <textarea id="respuesta" name="respuesta" rows="3" maxlength="2000" required
                                  class="form-control @error('respuesta') is-invalid @enderror">{{ old('respuesta') }}</textarea>
                        @error('respuesta')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Si te piden un documento, súbelo primero en <a href="{{ route('alumno.documentos.index') }}">Mis documentos</a> y aquí avisa que ya lo subiste.</div>
                        <button type="submit" class="btn btn-warning mt-3">Enviar respuesta</button>
                    </form>
                @endcan
            </div>
        </section>
    @endif

    <div class="row g-4">
        @if ($preregistro)
            <div class="col-lg-5">
                <section class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">Datos de la solicitud</h2>
                        <dl class="row mb-0 small">
                            <dt class="col-5">Carrera</dt><dd class="col-7">{{ $preregistro->carrera->nombre }}</dd>
                            <dt class="col-5">Modalidad</dt><dd class="col-7">{{ $preregistro->modalidad->nombre }}</dd>
                            <dt class="col-5">Periodo</dt><dd class="col-7">{{ $preregistro->convocatoria->periodo->nombre }}</dd>
                            <dt class="col-5">Convocatoria</dt><dd class="col-7">{{ $preregistro->convocatoria->nombre }}</dd>
                            <dt class="col-5">Estado</dt><dd class="col-7">{{ $preregistro->etiquetaEstado() }}</dd>
                        </dl>
                        <a href="{{ route('alumno.documentos.index') }}" class="btn btn-outline-primary btn-sm mt-3">Mis documentos</a>
                    </div>
                </section>
            </div>
        @endif

        <div class="{{ $preregistro ? 'col-lg-7' : 'col-12' }}">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3">Historial</h2>
                    <ol class="linea-tiempo mb-0">
                        @foreach ($tramite->historial as $evento)
                            <li>
                                <div class="fw-semibold">{{ $evento->estado_nuevo->etiqueta() }}</div>
                                <div class="small text-body-secondary">
                                    {{ $evento->created_at->timezone($zona)->format('d/m/Y H:i') }} ·
                                    {{ $evento->usuario_id === $tramite->solicitante_id ? 'Tú' : 'Servicios Escolares' }}
                                </div>
                                @if ($evento->motivo)
                                    <div class="small mt-1">{{ $evento->motivo }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>
    </div>
@endsection
