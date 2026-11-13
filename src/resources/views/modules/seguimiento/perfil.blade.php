@extends('layouts.app')

@section('titulo', 'Perfil')

@section('contenido')
    <h1 class="h3 mb-4">Perfil</h1>

    @if ($persona === null)
        <div class="alert alert-info">
            Tu perfil se forma con los datos de tu <a href="{{ route('alumno.ingreso.create') }}">solicitud de ingreso</a>.
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-7">
                <section class="card h-100">
                    <div class="card-body">
                        <h2 class="h5 mb-3">{{ $alumno ? 'Perfil institucional' : 'Perfil de ingreso del aspirante' }}</h2>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Nombre</dt><dd class="col-sm-8">{{ $persona->nombreCompleto() }}</dd>
                            <dt class="col-sm-4">CURP</dt><dd class="col-sm-8 folio">{{ $persona->curp ?? '—' }}</dd>
                            <dt class="col-sm-4">Correo</dt><dd class="col-sm-8">{{ $persona->correo ?? $usuario->email }}</dd>
                            <dt class="col-sm-4">Teléfono</dt><dd class="col-sm-8">{{ $persona->telefono ?? '—' }}</dd>
                            @if ($alumno)
                                <dt class="col-sm-4">Matrícula</dt><dd class="col-sm-8 folio">{{ $alumno->matricula }}</dd>
                                <dt class="col-sm-4">Carrera</dt><dd class="col-sm-8">{{ $alumno->carrera->nombre }}</dd>
                                <dt class="col-sm-4">Modalidad</dt><dd class="col-sm-8">{{ $alumno->modalidad->nombre }}</dd>
                                <dt class="col-sm-4">Cuatrimestre</dt><dd class="col-sm-8">{{ $alumno->cuatrimestre_actual }}.º</dd>
                            @elseif ($preregistro)
                                <dt class="col-sm-4">Carrera solicitada</dt><dd class="col-sm-8">{{ $preregistro->carrera->nombre }}</dd>
                                <dt class="col-sm-4">Modalidad</dt><dd class="col-sm-8">{{ $preregistro->modalidad->nombre }}</dd>
                                <dt class="col-sm-4">Periodo de ingreso</dt><dd class="col-sm-8">{{ $preregistro->convocatoria->periodo->nombre }}</dd>
                                <dt class="col-sm-4">Solicitud</dt><dd class="col-sm-8"><span class="folio">{{ $preregistro->folio }}</span> · {{ $preregistro->etiquetaEstado() }}</dd>
                            @endif
                        </dl>
                        <p class="small text-body-secondary mt-3 mb-0">¿Algún dato está mal? Acude a Servicios Escolares para corregirlo.</p>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                @if ($alumno)
                    <section class="credencial p-4 shadow-sm" aria-label="Credencial digital estudiantil">
                        <div class="d-flex justify-content-between small text-white-50 mb-4">
                            <span class="fw-bold text-white">UPM</span>
                            <span>Credencial digital</span>
                        </div>
                        <div class="fs-5 fw-semibold">{{ $persona->nombreCompleto() }}</div>
                        <div class="folio mb-3">{{ $alumno->matricula }}</div>
                        <div class="small">{{ $alumno->carrera->nombre }}</div>
                        <div class="small text-white-50">{{ $alumno->modalidad->nombre }} · {{ $alumno->cuatrimestre_actual }}.º cuatrimestre · {{ ucfirst($alumno->estatus) }}</div>
                    </section>
                    <p class="small text-body-secondary mt-2">La verificación con código QR se agregará junto con los documentos verificables.</p>
                @else
                    <section class="card h-100">
                        <div class="card-body">
                            <h2 class="h6">Credencial digital</h2>
                            <p class="small text-body-secondary mb-0">Se activa cuando seas aceptado e inscrito y tengas matrícula.</p>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    @endif
@endsection
