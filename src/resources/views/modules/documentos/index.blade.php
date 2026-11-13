@extends('layouts.app')

@section('titulo', 'Documentos')

@section('contenido')
    <h1 class="h3 mb-1">Revisión de documentos</h1>
    <p class="text-body-secondary">Documentos que entregan los aspirantes con su solicitud de ingreso. La emisión de documentos con código de verificación llega en el Sprint 7.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-auto">
            <label for="estado" class="form-label small mb-1">Estado</label>
            <select id="estado" name="estado" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach (\App\Models\Documento::ESTADOS as $clave => [$etiqueta])
                    <option value="{{ $clave }}" @selected($estado === $clave)>{{ $etiqueta }} ({{ $conteo[$clave] ?? 0 }})</option>
                @endforeach
                <option value="todos" @selected($estado === 'todos')>Todos</option>
            </select>
        </div>
        <div class="col-sm-5 col-md-4">
            <label for="q" class="form-label small mb-1">Buscar aspirante</label>
            <input type="search" id="q" name="q" value="{{ $busqueda }}" class="form-control form-control-sm" placeholder="Nombre o CURP">
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Buscar</button></div>
    </form>

    <section class="card">
        <div class="card-body">
            @if ($documentos->isEmpty())
                <p class="text-body-secondary mb-0">No hay documentos en este estado.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr><th>Aspirante</th><th>Documento</th><th>Recibido</th><th>Estado</th><th>Revisión</th><th class="text-end">Acciones</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($documentos as $documento)
                            <tr>
                                <td>
                                    <div>{{ $documento->persona->nombreCompleto() }}</div>
                                    <div class="small folio text-body-secondary">{{ $documento->persona->curp }}</div>
                                </td>
                                <td>{{ $documento->tipo->nombre }}</td>
                                <td class="text-nowrap small">{{ $documento->created_at->timezone(config('escolares.zona_horaria'))->format('d/m/Y H:i') }}</td>
                                <td><span class="badge text-bg-{{ $documento->colorEstado() }}">{{ $documento->etiquetaEstado() }}</span></td>
                                <td class="small">
                                    @if ($documento->ultimaVerificacion)
                                        {{ $documento->ultimaVerificacion->verificador->name }}
                                        @if (! empty($documento->ultimaVerificacion->detalle['observacion']))
                                            <div class="text-body-secondary">{{ $documento->ultimaVerificacion->detalle['observacion'] }}</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('documentos.archivo', $documento) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">Ver archivo</a>
                                    @if ($documento->estado === 'pendiente')
                                        @can('verificar', $documento)
                                            <form method="POST" action="{{ route('documentos.verificar', $documento) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="resultado" value="valido">
                                                <button class="btn btn-sm btn-success">Validar</button>
                                            </form>
                                            <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse"
                                                    data-bs-target="#obs-{{ $documento->id }}" aria-expanded="false">Observar</button>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                            @if ($documento->estado === 'pendiente')
                                @can('verificar', $documento)
                                    <tr class="collapse" id="obs-{{ $documento->id }}">
                                        <td colspan="6">
                                            <form method="POST" action="{{ route('documentos.verificar', $documento) }}" class="row g-2 align-items-end">
                                                @csrf
                                                <input type="hidden" name="resultado" value="rechazado">
                                                <div class="col-md-9">
                                                    <label for="observacion-{{ $documento->id }}" class="form-label small mb-1">Qué debe corregir el aspirante</label>
                                                    <input type="text" id="observacion-{{ $documento->id }}" name="observacion" maxlength="500" required class="form-control form-control-sm">
                                                </div>
                                                <div class="col-md-3"><button class="btn btn-sm btn-danger w-100">Guardar observación</button></div>
                                            </form>
                                        </td>
                                    </tr>
                                @endcan
                            @endif
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div class="mt-3">{{ $documentos->links() }}</div>
@endsection
