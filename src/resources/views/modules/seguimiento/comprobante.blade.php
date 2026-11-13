@extends('layouts.app')

@section('titulo', 'Comprobante '.$tramite->folio)

@section('contenido')
    @php($zona = config('escolares.zona_horaria'))
    @php($persona = $preregistro?->persona ?? $tramite->solicitante->persona)

    <div class="d-flex justify-content-end gap-2 mb-3 no-imprimir">
        <a href="{{ route('alumno.tramites.show', $tramite) }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimir</button>
    </div>

    <article class="card comprobante mx-auto" style="max-width: 46rem">
        <div class="card-body p-4 p-md-5">
            <header class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                <div>
                    <div class="fw-bold text-primary">Servicios Escolares · UPM</div>
                    <div class="small text-body-secondary">Comprobante de trámite</div>
                </div>
                <div class="text-end">
                    <div class="small text-body-secondary">Folio</div>
                    <div class="folio fs-5 fw-semibold">{{ $tramite->folio }}</div>
                </div>
            </header>

            <h1 class="h4 mb-4">{{ $tramite->tipo->nombre }}</h1>

            <dl class="row">
                <dt class="col-sm-4">Solicitante</dt>
                <dd class="col-sm-8">{{ $persona?->nombreCompleto() ?? $tramite->solicitante->name }}</dd>
                @if ($persona?->curp)
                    <dt class="col-sm-4">CURP</dt><dd class="col-sm-8 folio">{{ $persona->curp }}</dd>
                @endif
                @if ($preregistro)
                    <dt class="col-sm-4">Carrera</dt><dd class="col-sm-8">{{ $preregistro->carrera->nombre }}</dd>
                    <dt class="col-sm-4">Modalidad</dt><dd class="col-sm-8">{{ $preregistro->modalidad->nombre }}</dd>
                    <dt class="col-sm-4">Periodo de ingreso</dt><dd class="col-sm-8">{{ $preregistro->convocatoria->periodo->nombre }}</dd>
                @endif
                <dt class="col-sm-4">Fecha de solicitud</dt>
                <dd class="col-sm-8">{{ $tramite->created_at->timezone($zona)->translatedFormat('j \d\e F \d\e Y, H:i') }}</dd>
                <dt class="col-sm-4">Estado actual</dt>
                <dd class="col-sm-8">{{ $tramite->estado->etiqueta() }}</dd>
            </dl>

            <p class="small text-body-secondary border-top pt-3 mb-0">
                Conserva este comprobante; con el folio puedes dar seguimiento a tu trámite en el portal.
                Generado el {{ now($zona)->format('d/m/Y H:i') }}. Este comprobante no sustituye a los documentos oficiales.
            </p>
        </div>
    </article>
@endsection
