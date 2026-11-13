@extends('layouts.app')

@section('titulo', 'Mis documentos')

@section('contenido')
    <h1 class="h3 mb-1">Mis documentos</h1>
    <p class="text-body-secondary">Sube los documentos que pide la convocatoria. Servicios Escolares los revisa y aquí verás el resultado.</p>

    @if ($preregistro === null)
        <div class="alert alert-warning">
            Primero envía tu <a href="{{ route('alumno.ingreso.create') }}">solicitud de ingreso</a>; después podrás subir tus documentos.
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-5">
                <section class="card">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Cargar documento</h2>
                        <form method="POST" action="{{ route('alumno.documentos.store') }}" enctype="multipart/form-data" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="tipo_documento_id" class="form-label">Tipo de documento <span class="text-danger">*</span></label>
                                <select id="tipo_documento_id" name="tipo_documento_id" class="form-select @error('tipo_documento_id') is-invalid @enderror" required>
                                    <option value="">Selecciona</option>
                                    @foreach ($requeridos as $tipo)
                                        <option value="{{ $tipo->id }}" @selected((int) old('tipo_documento_id') === $tipo->id)>{{ $tipo->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('tipo_documento_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="archivo" class="form-label">Archivo <span class="text-danger">*</span></label>
                                <input type="file" id="archivo" name="archivo" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                       class="form-control @error('archivo') is-invalid @enderror" required aria-describedby="archivo-ayuda">
                                <div id="archivo-ayuda" class="form-text">PDF, JPG o PNG de hasta {{ intdiv($maxKb, 1024) }} MB.</div>
                                @error('archivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary">Subir documento</button>
                        </form>
                    </div>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="card">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Documentos de tu solicitud <span class="folio text-body-secondary small">{{ $preregistro->folio }}</span></h2>
                        @php($entregados = $documentos->pluck('tipo_documento_id')->unique())
                        <ul class="list-unstyled small mb-3">
                            @foreach ($requeridos as $tipo)
                                <li>
                                    @if ($entregados->contains($tipo->id)) <span class="text-success" aria-hidden="true">✓</span>
                                    @else <span class="text-body-tertiary" aria-hidden="true">○</span> @endif
                                    {{ $tipo->nombre }}
                                </li>
                            @endforeach
                        </ul>

                        @if ($documentos->isEmpty())
                            <p class="text-body-secondary mb-0">Aún no has subido documentos.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                    <tr><th>Documento</th><th>Fecha</th><th>Estado</th><th>Observación</th><th></th></tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($documentos as $documento)
                                        <tr>
                                            <td>{{ $documento->tipo->nombre }}</td>
                                            <td class="text-nowrap">{{ $documento->created_at->timezone(config('escolares.zona_horaria'))->format('d/m/Y H:i') }}</td>
                                            <td><span class="badge text-bg-{{ $documento->colorEstado() }}">{{ $documento->etiquetaEstado() }}</span></td>
                                            <td class="small">{{ $documento->ultimaVerificacion?->detalle['observacion'] ?? '—' }}</td>
                                            <td><a href="{{ route('alumno.documentos.archivo', $documento) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">Ver</a></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    @endif
@endsection
