@extends('layouts.app')

@section('titulo', 'Actas de calificaciones')

@section('contenido')
    <x-encabezado-modulo seccion="Servicios Escolares" titulo="Actas de calificaciones">
        Servicios Escolares cierra el acta cuando todo el grupo tiene calificación. Después, un cambio lo solicita el docente, lo autoriza la Secretaría Académica y lo aplica Servicios Escolares.
    </x-encabezado-modulo>
    @include('modules.academico.partials.navegacion')

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="d-flex gap-1 mb-3">
        @foreach (['abierta' => 'Abiertas', 'cerrada' => 'Cerradas', 'todas' => 'Todas'] as $clave => $etiqueta)
            <a href="{{ route('academico.actas', ['estado' => $clave]) }}" @class(['btn btn-sm', 'btn-primary' => $estado === $clave, 'btn-outline-secondary' => $estado !== $clave])>{{ $etiqueta }}</a>
        @endforeach
    </div>

    <section class="card">
        <div class="card-body">
            @if ($actas->isEmpty())
                <p class="text-body-secondary mb-0">No hay actas en este estado.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Materia</th><th>Grupo</th><th>Periodo</th><th>Docente</th><th>Capturadas</th><th>Estado</th><th class="text-end"></th></tr></thead>
                        <tbody>
                        @foreach ($actas as $acta)
                            <tr>
                                <td>{{ $acta->materia }}</td>
                                <td>{{ $acta->grupo }}</td>
                                <td class="small">{{ $acta->periodo }}</td>
                                <td class="small">{{ $acta->docente ?? '—' }}</td>
                                <td>{{ $acta->capturadas }} / {{ $acta->inscritos }}</td>
                                <td><span class="badge text-bg-{{ $acta->estado === 'abierta' ? 'success' : 'secondary' }}">{{ ucfirst($acta->estado) }}</span>
                                    @if ($acta->cerrada_at)<div class="small text-body-secondary">{{ \Illuminate\Support\Carbon::parse($acta->cerrada_at)->timezone(config('escolares.zona_horaria'))->format('d/m/Y') }}</div>@endif
                                </td>
                                <td class="text-end">
                                    @if ($acta->estado === 'abierta')
                                        @can('actas.cerrar')
                                            <form method="POST" action="{{ route('academico.actas.cerrar', $acta->id) }}" onsubmit="return confirm('¿Cerrar el acta? Después solo se cambia con el proceso de corrección.')">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-primary" @disabled($acta->capturadas < $acta->inscritos)>Cerrar acta</button>
                                            </form>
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
    <div class="mt-3">{{ $actas->links() }}</div>
@endsection
