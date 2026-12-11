@extends('layouts.app')

@section('titulo', 'Correcciones de calificación')

@section('contenido')
    <x-encabezado-modulo seccion="Calificaciones" titulo="Correcciones de calificación">
        La solicita el docente, la autoriza la Secretaría Académica y la aplica Servicios Escolares.
    </x-encabezado-modulo>
    @canany(['calificaciones.autorizar_correccion', 'calificaciones.aplicar_correccion'])
        @include('modules.academico.partials.navegacion')
    @else
        <a href="{{ route('academico.index') }}" class="small d-inline-block mb-3">← Mis grupos</a>
    @endcanany

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="card">
        <div class="card-body">
            @if ($correcciones->isEmpty())
                <p class="text-body-secondary mb-0">No hay correcciones.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Alumno</th><th>Materia</th><th>Cambio</th><th>Motivo</th><th>Estado</th><th class="text-end"></th></tr></thead>
                        <tbody>
                        @foreach ($correcciones as $c)
                            @php($colores = ['solicitada' => 'warning', 'autorizada' => 'info', 'rechazada' => 'danger', 'aplicada' => 'success'])
                            @php($etiquetas = ['solicitada' => 'Espera visto bueno de SAC', 'autorizada' => 'Autorizada · por aplicar', 'rechazada' => 'Rechazada', 'aplicada' => 'Aplicada'])
                            <tr>
                                <td><span class="folio">{{ $c->matricula }}</span><div class="small">{{ $c->nombres }} {{ $c->primer_apellido }}</div></td>
                                <td>{{ $c->materia }} <span class="small text-body-secondary">· grupo {{ $c->grupo }}</span><div class="small text-body-secondary">Solicita {{ $c->docente }}</div></td>
                                <td class="text-nowrap">{{ rtrim(rtrim($c->valor_anterior, '0'), '.') }} → <strong>{{ rtrim(rtrim($c->valor_nuevo, '0'), '.') }}</strong></td>
                                <td class="small">{{ $c->motivo }}@if ($c->motivo_resolucion)<div class="text-body-secondary">SAC: {{ $c->motivo_resolucion }}</div>@endif</td>
                                <td><span class="badge text-bg-{{ $colores[$c->estado] }}">{{ $etiquetas[$c->estado] }}</span></td>
                                <td class="text-end" style="min-width: 14rem">
                                    @if ($c->estado === 'solicitada')
                                        @can('calificaciones.autorizar_correccion')
                                            <form method="POST" action="{{ route('academico.correcciones.resolver', $c->id) }}" class="mb-1">
                                                @csrf
                                                <input type="hidden" name="decision" value="autorizar">
                                                <button class="btn btn-sm btn-success w-100">Dar visto bueno</button>
                                            </form>
                                            <details>
                                                <summary class="btn btn-sm btn-outline-danger w-100">Rechazar</summary>
                                                <form method="POST" action="{{ route('academico.correcciones.resolver', $c->id) }}" class="mt-1">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="rechazar">
                                                    <input type="text" name="motivo" required maxlength="1000" class="form-control form-control-sm mb-1" placeholder="Motivo del rechazo" aria-label="Motivo del rechazo">
                                                    <button class="btn btn-sm btn-danger w-100">Confirmar rechazo</button>
                                                </form>
                                            </details>
                                        @endcan
                                    @elseif ($c->estado === 'autorizada')
                                        @can('calificaciones.aplicar_correccion')
                                            <form method="POST" action="{{ route('academico.correcciones.aplicar', $c->id) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-primary w-100">Aplicar corrección</button>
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
    <div class="mt-3">{{ $correcciones->links() }}</div>
@endsection
