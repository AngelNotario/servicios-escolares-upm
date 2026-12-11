@extends('layouts.app')

@section('titulo', 'Alumnos no promovidos')

@section('contenido')
    <x-encabezado-modulo seccion="Servicios Escolares" titulo="Alumnos no promovidos">
        Un alumno no es promovido cuando adeuda 4 asignaturas acumuladas. Tiene dos opciones: baja o repetir el cuatrimestre; Servicios Escolares registra la decisión.
    </x-encabezado-modulo>
    @include('modules.academico.partials.navegacion')

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Por resolver</h2>
            @if ($pendientes->isEmpty())
                <p class="text-body-secondary mb-0">No hay alumnos con reprobación acumulada por resolver.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Alumno</th><th>Programa</th><th>Adeuda</th><th style="min-width: 22rem">Resolución</th></tr></thead>
                        <tbody>
                        @foreach ($pendientes as $a)
                            <tr>
                                <td><span class="folio">{{ $a->matricula }}</span><div class="small">{{ trim("{$a->nombres} {$a->primer_apellido} {$a->segundo_apellido}") }}</div></td>
                                <td class="small">{{ $a->carrera }} · {{ $a->cuatrimestre_actual }}.º cuatrimestre</td>
                                <td>{{ $a->reprobadas_acumuladas }} asignaturas</td>
                                <td>
                                    @can('alumnos.resolver_situacion')
                                        <form method="POST" action="{{ route('academico.situacion.resolver', $a->id) }}" class="row g-1">
                                            @csrf
                                            <div class="col-sm-5">
                                                <select name="resolucion" class="form-select form-select-sm" required aria-label="Resolución">
                                                    <option value="repetir_cuatrimestre">Repetir cuatrimestre</option>
                                                    <option value="baja">Baja</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-7"><input type="text" name="motivo" required maxlength="1000" class="form-control form-control-sm" placeholder="Decisión del alumno / oficio" aria-label="Motivo"></div>
                                            <div class="col-12"><button class="btn btn-sm btn-primary w-100">Registrar</button></div>
                                        </form>
                                    @else
                                        <span class="small text-body-secondary">Lo registra Servicios Escolares.</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <h2 class="h5">Resueltos recientemente</h2>
            @if ($resueltos->isEmpty())
                <p class="text-body-secondary mb-0">Sin resoluciones registradas.</p>
            @else
                <ul class="list-unstyled small mb-0">
                    @foreach ($resueltos as $r)
                        <li class="border-bottom py-1"><span class="folio">{{ $r->matricula }}</span> · {{ $r->resolucion === 'baja' ? 'Baja' : 'Repite cuatrimestre' }} · {{ $r->condiciones }} · {{ $r->resuelto_por }}, {{ \Illuminate\Support\Carbon::parse($r->resuelto_at)->timezone(config('escolares.zona_horaria'))->format('d/m/Y') }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
