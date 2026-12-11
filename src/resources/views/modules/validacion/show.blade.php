@extends('layouts.app')

@section('titulo', 'Trámite '.$tramite->folio)

@section('contenido')
    @php($zona = config('escolares.zona_horaria'))
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <a href="{{ route('validacion.index') }}" class="small">← Bandeja de trámites</a>
            <h1 class="h3 mb-1">{{ $tramite->tipo->nombre }}</h1>
            <p class="mb-0">Folio <span class="folio fw-semibold">{{ $tramite->folio }}</span> ·
                <span class="badge text-bg-{{ $tramite->estado->color() }}">{{ $tramite->estado->etiqueta() }}</span>
                · {{ $tramite->canal === 'presencial' ? 'Recibido en ventanilla' : 'Recibido en línea' }}
                @if ($tramite->vence_el)
                    · plazo <span @class(['text-danger fw-semibold' => $tramite->vencido()])>{{ $tramite->vence_el->format('d/m/Y') }}{{ $tramite->vencido() ? ' (vencido)' : '' }}</span>
                @endif
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h5">Solicitante</h2>
                    @if ($persona)
                        <dl class="row mb-0 small">
                            <dt class="col-4">Nombre</dt><dd class="col-8">{{ $persona->nombreCompleto() }}</dd>
                            <dt class="col-4">CURP</dt><dd class="col-8 folio">{{ $persona->curp }}</dd>
                            <dt class="col-4">Nacimiento</dt><dd class="col-8">{{ $persona->fecha_nacimiento?->format('d/m/Y') }}{{ $esMenor ? ' · menor de edad al cierre del registro' : '' }}</dd>
                            <dt class="col-4">Contacto</dt><dd class="col-8">{{ $persona->correo }} · {{ $persona->telefono }}</dd>
                            @if ($persona->domicilio)
                                <dt class="col-4">Domicilio</dt><dd class="col-8">{{ $persona->domicilio }}, {{ $persona->municipio_residencia }}, {{ $persona->entidad_residencia }} · CP {{ $persona->codigo_postal }}</dd>
                            @endif
                        </dl>
                    @else
                        <p class="mb-0">{{ $tramite->solicitante?->name }} · {{ $tramite->solicitante?->email }}</p>
                    @endif
                </div>
            </section>

            @if ($preregistro)
                <section class="card mb-4">
                    <div class="card-body">
                        <h2 class="h5">Solicitud de ingreso</h2>
                        <dl class="row mb-0 small">
                            <dt class="col-4">Programa</dt><dd class="col-8">{{ $preregistro->carrera->nombre }}</dd>
                            <dt class="col-4">Modalidad</dt><dd class="col-8">{{ $preregistro->modalidad->nombre }}</dd>
                            <dt class="col-4">Convocatoria</dt><dd class="col-8">{{ $preregistro->convocatoria->nombre }} · {{ $preregistro->convocatoria->periodo->nombre }}</dd>
                            <dt class="col-4">Bachillerato</dt><dd class="col-8">{{ $preregistro->bachillerato_escuela }} · promedio {{ $preregistro->bachillerato_promedio }}</dd>
                            <dt class="col-4">Estado</dt><dd class="col-8">{{ $preregistro->etiquetaEstado() }}</dd>
                        </dl>
                        @if ($requisitos->isNotEmpty())
                            <h3 class="h6 mt-3">Requisitos de la convocatoria</h3>
                            <ul class="list-unstyled small mb-0">
                                @foreach ($requisitos as $r)
                                    @php($color = ['valido' => 'success', 'pendiente' => 'warning', 'rechazado' => 'danger', 'falta' => 'secondary'][$r['estado']])
                                    @php($texto = ['valido' => 'Validado', 'pendiente' => 'Por revisar', 'rechazado' => 'Con observaciones', 'falta' => 'No entregado'][$r['estado']])
                                    <li class="d-flex justify-content-between border-bottom py-1">
                                        <span>{{ $r['nombre'] }}{{ $r['obligatorio'] ? '' : ' (opcional)' }}</span>
                                        <span class="badge text-bg-{{ $color }}">{{ $texto }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            @endif

            @if ($reinscripcion)
                <section class="card mb-4">
                    <div class="card-body">
                        <h2 class="h5">Reinscripción</h2>
                        <p class="small mb-2">{{ $reinscripcion->periodo }} · pasa a {{ $reinscripcion->cuatrimestre }}.º cuatrimestre · {{ ucfirst(str_replace('_', ' ', $reinscripcion->estado)) }}</p>
                        <ul class="list-unstyled small mb-0">
                            @foreach ($requisitosReinscripcion as $r)
                                @php($color = ['valido' => 'success', 'pendiente' => 'warning', 'rechazado' => 'danger', 'falta' => 'secondary'][$r['estado']])
                                @php($texto = ['valido' => 'Validado', 'pendiente' => 'Por revisar', 'rechazado' => 'Con observaciones', 'falta' => 'No entregado'][$r['estado']])
                                <li class="d-flex justify-content-between border-bottom py-1">
                                    <span>{{ $r['nombre'] }}{{ $r['obligatorio'] ? '' : ' (si aplica)' }}</span>
                                    <span class="badge text-bg-{{ $color }}">{{ $texto }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

            @if ($emitidos->isNotEmpty())
                <section class="card mb-4">
                    <div class="card-body">
                        <h2 class="h5">Documentos emitidos</h2>
                        @foreach ($emitidos as $e)
                            <p class="small mb-1">Código <a href="{{ route('verificar.mostrar', $e->codigo_verificacion) }}" target="_blank" rel="noopener" class="folio">{{ $e->codigo_verificacion }}</a>
                                · {{ $e->revocado_at ? 'Revocado: '.$e->motivo_revocacion : 'Vigente' }}</p>
                            <p class="small text-body-secondary mb-2 text-break">SHA-256 {{ $e->sha256 }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($alumno)
                <section class="card mb-4 border-success">
                    <div class="card-body">
                        <h2 class="h5">Alumno</h2>
                        <p class="mb-1">Matrícula <span class="folio fw-semibold">{{ $alumno->matricula }}</span> · {{ $alumno->carrera }} · cuatrimestre {{ $alumno->cuatrimestre_actual }}</p>
                        <p class="mb-0 small">Estatus {{ str_replace('_', ' ', $alumno->estatus) }} · situación {{ str_replace('_', ' ', $alumno->situacion_academica) }}</p>
                        @if ($alumno->inscripcion_condicionada)
                            <div class="alert alert-warning small mt-2 mb-0">Inscripción condicionada: adeuda el certificado de bachillerato; fecha límite {{ \Illuminate\Support\Carbon::parse($alumno->certificado_limite)->format('d/m/Y') }}.</div>
                        @endif
                    </div>
                </section>
            @endif

            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h5">Documentos</h2>
                    @if ($documentos->isEmpty())
                        <p class="text-body-secondary mb-0 small">Todavía no ha subido documentos.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <tbody>
                                @foreach ($documentos as $documento)
                                    <tr>
                                        <td>{{ $documento->tipo->nombre }}<div class="small text-body-secondary">{{ $documento->created_at->timezone($zona)->format('d/m/Y H:i') }}</div></td>
                                        <td><span class="badge text-bg-{{ $documento->colorEstado() }}">{{ $documento->etiquetaEstado() }}</span>
                                            @if (! empty($documento->ultimaVerificacion?->detalle['observacion']))<div class="small text-body-secondary">{{ $documento->ultimaVerificacion->detalle['observacion'] }}</div>@endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('documentos.archivo', $documento) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">Ver</a>
                                            @if ($documento->estado === 'pendiente')
                                                @can('verificar', $documento)
                                                    <form method="POST" action="{{ route('documentos.verificar', $documento) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="resultado" value="valido">
                                                        <button class="btn btn-sm btn-success">Validar</button>
                                                    </form>
                                                    <details class="d-inline-block text-start">
                                                        <summary class="btn btn-sm btn-outline-danger">Observar</summary>
                                                        <form method="POST" action="{{ route('documentos.verificar', $documento) }}" class="mt-2" style="min-width: 16rem">
                                                            @csrf
                                                            <input type="hidden" name="resultado" value="rechazado">
                                                            <input type="text" name="observacion" maxlength="500" required class="form-control form-control-sm mb-1" placeholder="Qué debe corregir" aria-label="Observación">
                                                            <button class="btn btn-sm btn-danger">Guardar</button>
                                                        </form>
                                                    </details>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            @if ($puedeAsignarMatricula)
                <section class="card mb-4 border-primary">
                    <div class="card-body">
                        <h2 class="h5">Aceptar y asignar matrícula</h2>
                        <p class="small text-body-secondary">El aspirante recibe su matrícula cuando cumple los requisitos de ingreso. Si adeuda el certificado de bachillerato, puede inscribirse de forma condicionada: tendrá 6 meses para entregarlo.</p>
                        <form method="POST" action="{{ route('validacion.matricula', $tramite) }}">
                            @csrf
                            <label for="matricula" class="form-label">Matrícula</label>
                            <input id="matricula" name="matricula" value="{{ old('matricula') }}" maxlength="20" required class="form-control text-uppercase mb-2 @error('matricula') is-invalid @enderror">
                            @error('matricula')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="condicionada" name="condicionada" @checked(old('condicionada'))>
                                <label class="form-check-label small" for="condicionada">Inscripción condicionada (adeuda el certificado; firmó la carta compromiso)</label>
                            </div>
                            <button class="btn btn-primary w-100">Asignar matrícula</button>
                        </form>
                    </div>
                </section>
            @endif

            @if ($puedeEmitir)
                <section class="card mb-4 border-primary">
                    <div class="card-body">
                        <h2 class="h5">Emitir constancia de estudios</h2>
                        <p class="small text-body-secondary">Se genera el PDF con folio, código QR y huella SHA-256; cualquiera puede verificarlo en línea. El trámite pasa a «Listo para entrega» y el alumno lo descarga.</p>
                        <form method="POST" action="{{ route('validacion.emitir', $tramite) }}">
                            @csrf
                            <button class="btn btn-primary w-100">Emitir constancia</button>
                        </form>
                    </div>
                </section>
            @endif

            @if ($acciones !== [])
                <section class="card mb-4">
                    <div class="card-body">
                        <h2 class="h5">Acciones</h2>
                        @foreach ($acciones as $accion)
                            @php($destino = $accion['destino'])
                            <form method="POST" action="{{ route('validacion.mover', $tramite) }}" class="mb-3">
                                @csrf
                                <input type="hidden" name="destino" value="{{ $destino->value }}">
                                @if ($accion['motivo'])
                                    <label for="motivo-{{ $destino->value }}" class="form-label small mb-1">
                                        {{ match ($destino) { \App\Core\Enums\EstadoTramite::EsperaInformacion => 'Qué información falta', \App\Core\Enums\EstadoTramite::Rechazado => 'Motivo del rechazo', default => 'Motivo de la cancelación' } }}
                                        <span class="text-danger">*</span>
                                    </label>
                                    <textarea id="motivo-{{ $destino->value }}" name="motivo" rows="2" maxlength="1000" required class="form-control form-control-sm mb-1"></textarea>
                                @endif
                                <button @class(['btn btn-sm w-100', 'btn-outline-danger' => in_array($destino, [\App\Core\Enums\EstadoTramite::Rechazado, \App\Core\Enums\EstadoTramite::Cancelado], true), 'btn-outline-primary' => ! in_array($destino, [\App\Core\Enums\EstadoTramite::Rechazado, \App\Core\Enums\EstadoTramite::Cancelado], true)])>
                                    {{ match ($destino) {
                                        \App\Core\Enums\EstadoTramite::EnRevision => 'Tomar en revisión',
                                        \App\Core\Enums\EstadoTramite::EsperaInformacion => 'Pedir información al solicitante',
                                        \App\Core\Enums\EstadoTramite::ListoParaEntrega => 'Validar: listo para entrega',
                                        \App\Core\Enums\EstadoTramite::Entregado => 'Marcar como entregado',
                                        \App\Core\Enums\EstadoTramite::Rechazado => 'Rechazar',
                                        \App\Core\Enums\EstadoTramite::Cancelado => 'Cancelar trámite',
                                        default => $destino->etiqueta(),
                                    } }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="card">
                <div class="card-body">
                    <h2 class="h5 mb-3">Historial</h2>
                    <ol class="linea-tiempo mb-0">
                        @foreach ($tramite->historial as $evento)
                            <li>
                                <div class="fw-semibold">{{ $evento->estado_nuevo->etiqueta() }}</div>
                                <div class="small text-body-secondary">{{ $evento->created_at->timezone($zona)->format('d/m/Y H:i') }} · {{ $evento->usuario?->name }}</div>
                                @if ($evento->motivo)<div class="small mt-1">{{ $evento->motivo }}</div>@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>
    </div>
@endsection
