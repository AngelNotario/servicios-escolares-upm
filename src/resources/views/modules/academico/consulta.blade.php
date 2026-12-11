@extends('layouts.app')

@section('titulo', 'Gestión académica')

@section('contenido')
    <x-encabezado-modulo seccion="Servicios Escolares" titulo="Gestión académica">
        Materias, calificaciones y reinscripciones de los alumnos.
    </x-encabezado-modulo>
    @include('modules.academico.partials.navegacion')

    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-sm-6 col-md-4">
            <label for="q" class="form-label small mb-1">Buscar alumno</label>
            <input type="search" id="q" name="q" value="{{ $busqueda }}" class="form-control form-control-sm" placeholder="Matrícula o nombre">
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Buscar</button></div>
    </form>

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Materias inscritas</h2>
            @if ($inscripciones->isEmpty())
                <p class="text-body-secondary mb-0">No hay materias registradas.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr><th>Matrícula</th><th>Alumno</th><th>Materia</th><th>Grupo</th><th>Créditos</th><th>Calificación</th><th>Estado</th><th>Acta</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($inscripciones as $fila)
                            <tr>
                                <td class="folio">{{ $fila->matricula }}</td>
                                <td>{{ $fila->nombres }} {{ $fila->primer_apellido }}</td>
                                <td>{{ $fila->materia }}</td>
                                <td>{{ $fila->grupo }}</td>
                                <td>{{ rtrim(rtrim($fila->creditos, '0'), '.') }}</td>
                                <td>{{ $fila->calificacion_final ?? '—' }}</td>
                                <td>@include('modules.academico.partials.estado-materia', ['estado' => $fila->estado])</td>
                                <td class="small">{{ $fila->acta ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
    <div class="mb-4">{{ $inscripciones->links() }}</div>

    <section class="card">
        <div class="card-body">
            <h2 class="h5">Reinscripciones recientes</h2>
            @if ($reinscripciones->isEmpty())
                <p class="text-body-secondary mb-0">No hay reinscripciones registradas.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Matrícula</th><th>Periodo</th><th>Cuatrimestre</th><th>Estado</th></tr></thead>
                        <tbody>
                        @foreach ($reinscripciones as $fila)
                            <tr>
                                <td class="folio">{{ $fila->matricula }}</td>
                                <td>{{ $fila->periodo }}</td>
                                <td>{{ $fila->cuatrimestre }}.º</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $fila->estado)) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
