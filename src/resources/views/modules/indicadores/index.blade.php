@extends('layouts.app')

@section('titulo', 'Indicadores')

@section('contenido')
    <x-encabezado-modulo seccion="Indicadores" titulo="Panel de indicadores">
        Resumen de admisión, trámites, documentos y situación académica.
    </x-encabezado-modulo>

    @if (app()->environment('local'))
        <div class="alert alert-warning small">Entorno de pruebas: incluye registros ficticios. No son estadísticas oficiales.</div>
    @endif

    <div class="row g-3 mb-4">
        @foreach ($totales as $etiqueta => $total)
            <div class="col-6 col-lg-3">
                <div class="card h-100"><div class="card-body">
                    <div class="text-body-secondary small">{{ $etiqueta }}</div>
                    <div class="display-6 fw-semibold text-primary">{{ number_format($total) }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <section class="card h-100"><div class="card-body">
                <h2 class="h6">Trámites por estado</h2>
                @php($totalTramites = max(1, $tramitesPorEstado->sum('total')))
                @foreach ($tramitesPorEstado as $fila)
                    <div class="d-flex justify-content-between small mt-2"><span>{{ $fila['estado']->etiqueta() }}</span><strong>{{ $fila['total'] }}</strong></div>
                    <div class="progress" style="height: .5rem" role="progressbar" aria-label="{{ $fila['estado']->etiqueta() }}" aria-valuenow="{{ $fila['total'] }}" aria-valuemin="0" aria-valuemax="{{ $totalTramites }}">
                        <div class="progress-bar bg-{{ $fila['estado']->color() }}" style="width: {{ 100 * $fila['total'] / $totalTramites }}%"></div>
                    </div>
                @endforeach
            </div></section>
        </div>
        <div class="col-lg-4">
            <section class="card h-100"><div class="card-body">
                <h2 class="h6">Estado documental</h2>
                @php($totalDocumentos = max(1, $documentosPorEstado->sum('total')))
                @foreach ($documentosPorEstado as $fila)
                    <div class="d-flex justify-content-between small mt-2"><span>{{ $fila['etiqueta'] }}</span><strong>{{ $fila['total'] }}</strong></div>
                    <div class="progress" style="height: .5rem" role="progressbar" aria-label="{{ $fila['etiqueta'] }}" aria-valuenow="{{ $fila['total'] }}" aria-valuemin="0" aria-valuemax="{{ $totalDocumentos }}">
                        <div class="progress-bar bg-{{ $fila['color'] }}" style="width: {{ 100 * $fila['total'] / $totalDocumentos }}%"></div>
                    </div>
                @endforeach
            </div></section>
        </div>
        <div class="col-lg-4">
            <section class="card h-100"><div class="card-body">
                <h2 class="h6">Situación académica</h2>
                @forelse ($situaciones as $situacion => $total)
                    <div class="d-flex justify-content-between small mt-2"><span>{{ ucfirst(str_replace('_', ' ', $situacion)) }}</span><strong>{{ $total }}</strong></div>
                @empty
                    <p class="small text-body-secondary mb-0">Sin alumnos registrados.</p>
                @endforelse
            </div></section>
        </div>
    </div>

    <section class="card mb-4"><div class="card-body">
        <h2 class="h6">Alertas abiertas</h2>
        @forelse ($alertas as $alerta)
            <div class="border-bottom py-2 small">
                <span class="badge text-bg-{{ $alerta->severidad === 'critica' ? 'danger' : ($alerta->severidad === 'aviso' ? 'warning' : 'info') }}">{{ $alerta->severidad }}</span>
                @if ($alerta->matricula)<span class="folio">{{ $alerta->matricula }}</span> ·@endif
                {{ $alerta->mensaje }}
            </div>
        @empty
            <p class="small text-body-secondary mb-0">Sin alertas abiertas.</p>
        @endforelse
    </div></section>

    <section class="card"><div class="card-body">
        <h2 class="h6">Seguimiento académico</h2>
        <p class="small text-body-secondary">Créditos y situación registrados. Las resoluciones académicas las autoriza Servicios Escolares.</p>
        @if ($alumnos->isEmpty())
            <p class="small text-body-secondary mb-0">Sin alumnos registrados.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Matrícula</th><th>Alumno</th><th>Carrera</th><th>Créditos</th><th>Reprobadas</th><th>Situación</th></tr></thead>
                    <tbody>
                    @foreach ($alumnos as $fila)
                        <tr>
                            <td class="folio">{{ $fila->matricula }}</td>
                            <td>{{ $fila->nombres }} {{ $fila->primer_apellido }}</td>
                            <td>{{ $fila->carrera }}</td>
                            <td>{{ rtrim(rtrim($fila->creditos_acumulados, '0'), '.') ?: '0' }}</td>
                            <td>{{ $fila->reprobadas_acumuladas }}</td>
                            <td><span class="badge text-bg-{{ match ($fila->situacion_academica) { 'regular' => 'success', 'irregular', 'en_riesgo' => 'warning', default => 'danger' } }}">{{ ucfirst(str_replace('_', ' ', $fila->situacion_academica)) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $alumnos->links() }}</div>
        @endif
    </div></section>
@endsection
