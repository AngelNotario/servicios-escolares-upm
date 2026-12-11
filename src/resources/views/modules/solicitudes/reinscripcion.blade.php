@extends('layouts.app')

@section('titulo', 'Reinscripción')

@section('contenido')
    <x-encabezado-modulo seccion="Portal del alumno" titulo="Reinscripción">
        Solicita tu reinscripción al siguiente cuatrimestre y sube los documentos que pide Servicios Escolares. La recepción puede ser en línea o en ventanilla.
    </x-encabezado-modulo>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($alumno === null)
        <div class="alert alert-info">La reinscripción es para alumnos con matrícula.</div>
    @elseif ($periodo === null)
        <div class="alert alert-warning">No hay un periodo de reinscripción abierto. Servicios Escolares publica las fechas en el calendario escolar.</div>
    @elseif ($reinscripcion === null)
        <section class="card">
            <div class="card-body">
                <h2 class="h5">{{ $periodo->nombre }}</h2>
                <p class="mb-1">Reinscripción abierta del {{ \Illuminate\Support\Carbon::parse($periodo->inicio_reinscripcion)->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($periodo->fin_reinscripcion)->format('d/m/Y') }}.</p>
                <p class="small text-body-secondary">Necesitarás: {{ $tipos->where('obligatorio', true)->pluck('nombre')->implode(', ') }}. Y, solo si aplica: {{ $tipos->where('obligatorio', false)->pluck('nombre')->implode(', ') }}.</p>
                <form method="POST" action="{{ route('alumno.reinscripcion.store') }}">
                    @csrf
                    <button class="btn btn-primary">Solicitar mi reinscripción</button>
                </form>
            </div>
        </section>
    @else
        <div class="row g-4">
            <div class="col-lg-5">
                <section class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">{{ $periodo->nombre }}</h2>
                        <p class="mb-1">Pasas a <strong>{{ $reinscripcion->cuatrimestre }}.º cuatrimestre</strong>.</p>
                        @if ($tramite)
                            <p class="mb-3">Folio <span class="folio">{{ $tramite->folio }}</span> · <span class="badge text-bg-{{ $tramite->estado->color() }}">{{ $tramite->estado->etiqueta() }}</span></p>
                            <a href="{{ route('alumno.tramites.show', $tramite) }}" class="btn btn-outline-primary btn-sm">Ver seguimiento</a>
                        @endif
                        <h3 class="h6 mt-4">Documentos</h3>
                        <ul class="list-unstyled small mb-0">
                            @foreach ($requisitos as $r)
                                @php($color = ['valido' => 'success', 'pendiente' => 'warning', 'rechazado' => 'danger', 'falta' => 'secondary'][$r['estado']])
                                @php($texto = ['valido' => 'Validado', 'pendiente' => 'En revisión', 'rechazado' => 'Con observaciones', 'falta' => 'Falta'][$r['estado']])
                                <li class="d-flex justify-content-between border-bottom py-1"><span>{{ $r['nombre'] }}{{ $r['obligatorio'] ? '' : ' (si aplica)' }}</span><span class="badge text-bg-{{ $color }}">{{ $texto }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            </div>
            <div class="col-lg-7">
                @if (in_array($reinscripcion->estado, ['iniciada', 'pendiente_documentos'], true))
                    <section class="card mb-4">
                        <div class="card-body">
                            <h2 class="h5">Subir documento</h2>
                            <form method="POST" action="{{ route('alumno.reinscripcion.documento') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-md-6">
                                    <label for="tipo_documento_id" class="form-label small">Documento</label>
                                    <select id="tipo_documento_id" name="tipo_documento_id" class="form-select form-select-sm" required>
                                        @foreach ($tipos as $t)
                                            <option value="{{ $t->id }}">{{ $t->nombre }}{{ $t->obligatorio ? '' : ' (si aplica)' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="archivo" class="form-label small">Archivo (PDF, JPG o PNG, máx. {{ intdiv($maxKb, 1024) }} MB)</label>
                                    <input type="file" id="archivo" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required class="form-control form-control-sm">
                                </div>
                                <div class="col-12"><button class="btn btn-primary btn-sm">Subir</button></div>
                            </form>
                        </div>
                    </section>
                @else
                    <div class="alert alert-success">Tu reinscripción está {{ str_replace('_', ' ', $reinscripcion->estado) }}.</div>
                @endif
                @if ($documentos->isNotEmpty())
                    <section class="card">
                        <div class="card-body">
                            <h2 class="h5">Lo que has subido</h2>
                            <ul class="list-unstyled small mb-0">
                                @foreach ($documentos as $d)
                                    <li class="border-bottom py-1 d-flex justify-content-between gap-2">
                                        <span>{{ $d->tipo->nombre }}
                                            @if (! empty($d->ultimaVerificacion?->detalle['observacion']))<span class="d-block text-danger">{{ $d->ultimaVerificacion->detalle['observacion'] }}</span>@endif
                                        </span>
                                        <span class="badge text-bg-{{ $d->colorEstado() }}">{{ $d->etiquetaEstado() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    @endif
@endsection
