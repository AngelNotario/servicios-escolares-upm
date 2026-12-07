@extends('layouts.app')

@section('titulo', $catalogo['titulo'])

@section('contenido')
    <nav aria-label="Ruta" class="small mb-2"><a href="{{ route('admin.panel') }}">Configuración</a> / {{ $catalogo['titulo'] }}</nav>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">{{ $catalogo['titulo'] }}</h1>
            <p class="text-body-secondary mb-0">{{ $catalogo['descripcion'] }}</p>
        </div>
        @if ($catalogo['crear'])
            <a href="{{ route('admin.catalogos.create', $slug) }}" class="btn btn-primary">Agregar {{ $catalogo['singular'] }}</a>
        @endif
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <label for="q" class="visually-hidden">Buscar</label>
            <input type="search" id="q" name="q" value="{{ $busqueda }}" class="form-control form-control-sm" placeholder="Buscar">
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Buscar</button></div>
    </form>

    @php($columnas = collect($catalogo['campos'])->filter(fn ($c) => ! empty($c['lista'])))
    <section class="card">
        <div class="card-body">
            @if ($registros->isEmpty())
                <p class="text-body-secondary mb-0">No hay registros.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            @foreach ($columnas as $campo)<th>{{ $campo['etiqueta'] }}</th>@endforeach
                            <th class="text-end"><span class="visually-hidden">Acciones</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($registros as $registro)
                            <tr>
                                @foreach ($columnas as $campo)
                                    <td class="small">@include('modules.administracion.partials.valor', ['campo' => $campo, 'registro' => $registro])</td>
                                @endforeach
                                <td class="text-end"><a href="{{ route('admin.catalogos.edit', [$slug, $registro->id]) }}" class="btn btn-sm btn-outline-primary">Editar</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
    <div class="mt-3">{{ $registros->links() }}</div>
@endsection
