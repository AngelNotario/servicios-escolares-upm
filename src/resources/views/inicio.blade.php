@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
    <x-encabezado-modulo seccion="Gestión escolar" :titulo="$titulo">
        Trámites por atender y documentos pendientes de revisión.
    </x-encabezado-modulo>

    @if ($conteos->isNotEmpty())
        <div class="row g-3 mb-4">
            @foreach ($conteos as $fila)
                <div class="col-6 col-lg-3">
                    <div class="card h-100"><div class="card-body">
                        <div class="small text-body-secondary">{{ $fila['estado']->etiqueta() }}</div>
                        <div class="display-6 fw-semibold">{{ $fila['total'] }}</div>
                    </div></div>
                </div>
            @endforeach
            <div class="col-6 col-lg-3">
                <a href="{{ route('documentos.index') }}" class="card h-100 text-decoration-none text-body"><div class="card-body">
                    <div class="small text-body-secondary">Documentos por revisar</div>
                    <div class="display-6 fw-semibold">{{ $documentosPendientes }}</div>
                </div></a>
            </div>
        </div>

        <section class="card"><div class="card-body">
            <h2 class="h6">Trámites más antiguos por atender</h2>
            <p class="small text-body-secondary">Las acciones de validación (tomar, pedir información, aprobar, rechazar) se completan en la bandeja de validación académica, en desarrollo.</p>
            @if ($pendientes->isEmpty())
                <p class="text-body-secondary mb-0">No hay trámites pendientes.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Folio</th><th>Trámite</th><th>Solicitante</th><th>Recibido</th><th>Estado</th></tr></thead>
                        <tbody>
                        @foreach ($pendientes as $tramite)
                            @php($estado = \App\Core\Enums\EstadoTramite::from($tramite->estado))
                            <tr>
                                <td class="folio">{{ $tramite->folio }}</td>
                                <td>{{ $tramite->tipo }}</td>
                                <td>{{ $tramite->solicitante }}</td>
                                <td class="small text-nowrap">{{ \Illuminate\Support\Carbon::parse($tramite->created_at)->timezone(config('escolares.zona_horaria'))->format('d/m/Y') }}</td>
                                <td><span class="badge text-bg-{{ $estado->color() }}">{{ $estado->etiqueta() }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div></section>
    @else
        <p class="text-body-secondary">Tu cuenta no tiene módulos asignados todavía.</p>
    @endif
@endsection
