@extends('layouts.app')

@section('titulo', 'Portal docente')

@section('contenido')
    <x-encabezado-modulo seccion="Servicios Escolares" titulo="Portal docente">
        Captura de calificaciones de tus grupos mientras el acta está abierta.
    </x-encabezado-modulo>

    @if (! $escalaDefinida)
        <div class="alert alert-warning">
            <strong>Captura deshabilitada.</strong> Servicios Escolares aún no confirma la escala de calificación
            ni la mínima aprobatoria. Puedes consultar tus grupos; la captura se activa cuando se registren.
        </div>
    @elseif (app()->environment('local'))
        <div class="alert alert-info small mb-3">
            Escala vigente: 0 a {{ rtrim(rtrim(number_format($maxima, 2), '0'), '.') }}, mínima aprobatoria {{ rtrim(rtrim(number_format($minima, 2), '0'), '.') }}
            (valores provisionales del entorno de demostración, no normativa de la UPM).
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($grupos->isEmpty())
        <section class="card"><div class="card-body text-body-secondary">No tienes grupos asignados.</div></section>
    @else
        <form method="GET" class="card card-body mb-3">
            <label for="grupo" class="form-label">Grupo y materia</label>
            <select id="grupo" name="grupo" class="form-select" onchange="this.form.submit()">
                @foreach ($grupos as $opcion)
                    <option value="{{ $opcion->id }}" @selected($grupo && $grupo->id === $opcion->id)>
                        {{ $opcion->materia }} · grupo {{ $opcion->clave }} · {{ $opcion->periodo }} · acta {{ $opcion->acta ?? 'sin abrir' }}
                    </option>
                @endforeach
            </select>
        </form>

        @if ($grupo)
            @php($editable = $escalaDefinida && $grupo->acta === 'abierta')
            <section class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">{{ $grupo->materia }} <span class="text-body-secondary small">({{ $grupo->materia_clave }} · grupo {{ $grupo->clave }})</span></h2>
                        <span class="badge text-bg-{{ $grupo->acta === 'abierta' ? 'success' : 'secondary' }}">Acta {{ $grupo->acta ?? 'sin abrir' }}</span>
                    </div>
                    @if ($alumnos->isEmpty())
                        <p class="text-body-secondary mb-0">El grupo no tiene alumnos inscritos.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                <tr><th>Matrícula</th><th>Alumno</th><th style="width: 14rem">Calificación</th><th>Estado</th></tr>
                                </thead>
                                <tbody>
                                @foreach ($alumnos as $alumno)
                                    <tr>
                                        <td class="folio">{{ $alumno->matricula }}</td>
                                        <td>{{ trim("{$alumno->primer_apellido} {$alumno->segundo_apellido} {$alumno->nombres}") }}</td>
                                        <td>
                                            @if ($editable && in_array($alumno->estado, ['inscrita', 'en_curso', 'acreditada', 'no_acreditada'], true))
                                                <form method="POST" action="{{ route('academico.calificar', $alumno->id) }}" class="d-flex gap-1">
                                                    @csrf
                                                    <input type="number" name="calificacion" min="0" max="{{ $maxima }}" step="0.01" required
                                                           value="{{ $alumno->calificacion_final }}" class="form-control form-control-sm" style="width: 6rem"
                                                           aria-label="Calificación de {{ $alumno->nombres }} {{ $alumno->primer_apellido }}">
                                                    <button class="btn btn-sm btn-primary">Guardar</button>
                                                </form>
                                            @else
                                                {{ $alumno->calificacion_final ?? '—' }}
                                            @endif
                                        </td>
                                        <td>@include('modules.academico.partials.estado-materia', ['estado' => $alumno->estado])</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    @endif
@endsection
