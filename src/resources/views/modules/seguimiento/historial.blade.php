@extends('layouts.app')

@section('titulo', 'Historial académico')

@section('contenido')
    <x-encabezado-modulo seccion="Portal del alumno" titulo="Mi historial académico">
        Tus materias, calificaciones y créditos.
    </x-encabezado-modulo>

    @if ($alumno === null)
        <div class="alert alert-info">Tu historial académico aparece cuando ya eres alumno inscrito y tienes matrícula.</div>
    @else
        @php
            $avance = $alumno->creditos_totales > 0 ? min(100, round(100 * $alumno->creditos_acumulados / $alumno->creditos_totales)) : null;
            $coloresSituacion = ['regular' => 'success', 'irregular' => 'warning', 'en_riesgo' => 'warning', 'reprobacion_acumulada' => 'danger', 'repite_cuatrimestre' => 'danger'];
        @endphp
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="card h-100"><div class="card-body">
                <div class="text-body-secondary small">Matrícula</div>
                <div class="fs-5 folio">{{ $alumno->matricula }}</div>
                <div class="small">{{ $alumno->carrera }} · {{ $alumno->cuatrimestre_actual }}.º cuatrimestre</div>
            </div></div></div>
            <div class="col-md-4"><div class="card h-100"><div class="card-body">
                <div class="text-body-secondary small">Créditos acumulados</div>
                <div class="fs-5">{{ rtrim(rtrim($alumno->creditos_acumulados, '0'), '.') ?: '0' }} @if ($alumno->creditos_totales) <span class="small text-body-secondary">de {{ rtrim(rtrim($alumno->creditos_totales, '0'), '.') }}</span> @endif</div>
                @if ($avance !== null)
                    <div class="progress mt-2" style="height: .5rem" role="progressbar" aria-label="Avance en créditos" aria-valuenow="{{ $avance }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $avance }}%"></div>
                    </div>
                    <div class="small text-body-secondary mt-1">{{ $avance }} % del plan de estudios</div>
                @endif
            </div></div></div>
            <div class="col-md-4"><div class="card h-100"><div class="card-body">
                <div class="text-body-secondary small">Situación académica</div>
                <span class="badge fs-6 text-bg-{{ $coloresSituacion[$alumno->situacion_academica] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $alumno->situacion_academica)) }}</span>
                <div class="small text-body-secondary mt-2">Reprobadas acumuladas: {{ $alumno->reprobadas_acumuladas }}</div>
            </div></div></div>
        </div>

        @forelse ($materias as $periodo => $filas)
            <section class="card mb-3">
                <div class="card-body">
                    <h2 class="h6 mb-3">{{ $periodo }}</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Clave</th><th>Materia</th><th>Cuatrimestre</th><th>Créditos</th><th>Calificación</th><th>Estado</th></tr></thead>
                            <tbody>
                            @foreach ($filas as $fila)
                                <tr>
                                    <td class="folio">{{ $fila->clave }}</td>
                                    <td>{{ $fila->nombre }} @if ($fila->tipo === 'recursamiento')<span class="badge text-bg-light">recursamiento</span>@endif</td>
                                    <td>{{ $fila->cuatrimestre }}.º</td>
                                    <td>{{ rtrim(rtrim($fila->creditos, '0'), '.') }}</td>
                                    <td>{{ $fila->calificacion_final ?? '—' }}</td>
                                    <td>@include('modules.academico.partials.estado-materia', ['estado' => $fila->estado])</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @empty
            <div class="alert alert-light">Aún no tienes materias registradas.</div>
        @endforelse
    @endif
@endsection
