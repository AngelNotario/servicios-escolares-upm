@extends('layouts.app')

@section('titulo', 'Bandeja de trámites')

@section('contenido')
    <x-encabezado-modulo seccion="Servicios Escolares" titulo="Bandeja de trámites">
        Solicitudes de ingreso, reinscripciones y constancias. Cada etapa tiene un plazo de 1 a 3 días hábiles según el trámite.
    </x-encabezado-modulo>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        @php($estados = ['activos' => 'En proceso'] + collect(\App\Core\Enums\EstadoTramite::cases())->mapWithKeys(fn ($e) => [$e->value => $e->etiqueta()])->all() + ['todos' => 'Todos'])
        <nav aria-label="Filtrar por estado" class="d-flex flex-wrap gap-1">
            @foreach ($estados as $clave => $etiqueta)
                <a href="{{ route('validacion.index', array_filter(['estado' => $clave, 'tipo' => $filtros['tipo'], 'q' => $filtros['q']])) }}"
                   @class(['btn btn-sm', 'btn-primary' => $filtros['estado'] === $clave && ! $filtros['vencidos'], 'btn-outline-secondary' => $filtros['estado'] !== $clave || $filtros['vencidos']])>
                    {{ $etiqueta }}@if (isset($conteos[$clave])) <span class="badge text-bg-light">{{ $conteos[$clave] }}</span>@endif
                </a>
            @endforeach
            <a href="{{ route('validacion.index', ['vencidos' => 1]) }}" @class(['btn btn-sm', 'btn-danger' => $filtros['vencidos'], 'btn-outline-danger' => ! $filtros['vencidos']])>
                Vencidos <span class="badge text-bg-light">{{ $totalVencidos }}</span>
            </a>
        </nav>
        @can('tramites.capturar_presencial')
            <a href="{{ route('validacion.presencial.create') }}" class="btn btn-sm btn-success ms-auto">+ Solicitud en ventanilla</a>
        @endcan
    </div>

    <form method="GET" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="estado" value="{{ $filtros['estado'] }}">
        <div class="col-sm-6 col-md-5">
            <label for="q" class="form-label small mb-1">Buscar</label>
            <input type="search" id="q" name="q" value="{{ $filtros['q'] }}" class="form-control form-control-sm" placeholder="Folio, nombre, CURP o correo">
        </div>
        <div class="col-sm-4 col-md-3">
            <label for="tipo" class="form-label small mb-1">Tipo de trámite</label>
            <select id="tipo" name="tipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach ($tipos as $t)
                    <option value="{{ $t->id }}" @selected($filtros['tipo'] === $t->id)>{{ $t->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Buscar</button></div>
    </form>

    <section class="card">
        <div class="card-body">
            @if ($tramites->isEmpty())
                <p class="text-body-secondary mb-0">No hay trámites con estos filtros.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr><th>Folio</th><th>Trámite</th><th>Solicitante</th><th>Estado</th><th>Plazo</th><th class="text-end"></th></tr>
                        </thead>
                        <tbody>
                        @foreach ($tramites as $t)
                            <tr>
                                <td class="folio text-nowrap">{{ $t->folio }}@if ($t->canal === 'presencial')<div class="small text-body-secondary">Ventanilla</div>@endif</td>
                                <td>{{ $t->tipo->nombre }}</td>
                                <td>
                                    {{ $t->nombres ? trim("{$t->nombres} {$t->primer_apellido} {$t->segundo_apellido}") : $t->solicitante_nombre }}
                                    @if ($t->curp)<div class="small folio text-body-secondary">{{ $t->curp }}</div>@endif
                                </td>
                                <td><span class="badge text-bg-{{ $t->estado->color() }}">{{ $t->estado->etiqueta() }}</span></td>
                                <td class="text-nowrap small">
                                    @if ($t->vence_el)
                                        <span @class(['text-danger fw-semibold' => $t->vencido()])>{{ $t->vence_el->format('d/m/Y') }}</span>
                                        @if ($t->vencido())<div class="text-danger">Vencido</div>@endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ route('validacion.show', $t) }}" class="btn btn-sm btn-outline-primary">Atender</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div class="mt-3">{{ $tramites->links() }}</div>
@endsection
