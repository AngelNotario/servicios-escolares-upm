@extends('layouts.app')

@section('titulo', ($registro ? 'Editar ' : 'Agregar ').$catalogo['singular'])

@section('contenido')
    <nav aria-label="Ruta" class="small mb-2">
        <a href="{{ route('admin.panel') }}">Configuración</a> /
        <a href="{{ route('admin.catalogos.index', $slug) }}">{{ $catalogo['titulo'] }}</a> /
        {{ $registro ? 'Editar' : 'Agregar' }}
    </nav>
    <h1 class="h3 mb-3">{{ $registro ? 'Editar' : 'Agregar' }} {{ $catalogo['singular'] }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">Revisa los campos marcados en rojo.</div>
    @endif

    <form method="POST" action="{{ $registro ? route('admin.catalogos.update', [$slug, $registro->id]) : route('admin.catalogos.store', $slug) }}" class="card" novalidate>
        @csrf
        @if ($registro) @method('PUT') @endif
        <div class="card-body row g-3">
            @foreach ($catalogo['campos'] as $campo)
                @php
                    $nombre = $campo['nombre'];
                    $actual = old($nombre, $registro->{$nombre} ?? ($campo['tipo'] === 'bool' && ! $registro ? true : null));
                    $requerido = in_array('required', $campo['reglas'] ?? [], true);
                    $ancho = in_array($campo['tipo'], ['textarea', 'pivote'], true) ? 'col-12' : 'col-md-6';
                @endphp
                <div class="{{ $ancho }}">
                    @if ($campo['tipo'] === 'bool')
                        <div class="form-check mt-md-4">
                            <input type="hidden" name="{{ $nombre }}" value="0">
                            <input class="form-check-input" type="checkbox" value="1" id="{{ $nombre }}" name="{{ $nombre }}" @checked((bool) $actual) @disabled(! empty($campo['solo_lectura']))>
                            <label class="form-check-label" for="{{ $nombre }}">{{ $campo['etiqueta'] }}</label>
                        </div>
                    @else
                        <label for="{{ $nombre }}" class="form-label">{{ $campo['etiqueta'] }} @if ($requerido)<span class="text-danger">*</span>@endif</label>
                        @if (! empty($campo['solo_lectura']))
                            <input id="{{ $nombre }}" class="form-control-plaintext" value="{{ $actual }}" readonly>
                        @elseif ($campo['tipo'] === 'textarea')
                            <textarea id="{{ $nombre }}" name="{{ $nombre }}" rows="5" class="form-control @error($nombre) is-invalid @enderror">{{ $actual }}</textarea>
                        @elseif ($campo['tipo'] === 'select' || $campo['tipo'] === 'relacion')
                            @php($lista = $campo['tipo'] === 'select' ? $campo['opciones'] : ($opciones[$nombre] ?? []))
                            <select id="{{ $nombre }}" name="{{ $nombre }}" class="form-select @error($nombre) is-invalid @enderror">
                                <option value="">Selecciona</option>
                                @foreach ($lista as $clave => $etiqueta)
                                    <option value="{{ $clave }}" @selected((string) $actual === (string) $clave)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        @elseif ($campo['tipo'] === 'pivote')
                            @php($marcados = collect(old($nombre, $registro ? ($seleccionados[$nombre][$registro->id] ?? []) : []))->map(fn ($v) => (int) $v))
                            <div class="row row-cols-1 row-cols-md-2 g-1 @error($nombre) is-invalid @enderror">
                                @forelse ($opciones[$nombre] ?? [] as $id => $etiqueta)
                                    <div class="col"><div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="{{ $nombre }}[]" value="{{ $id }}" id="{{ $nombre }}-{{ $id }}" @checked($marcados->contains($id))>
                                        <label class="form-check-label" for="{{ $nombre }}-{{ $id }}">{{ $etiqueta }}</label>
                                    </div></div>
                                @empty
                                    <p class="small text-body-secondary">No hay opciones registradas.</p>
                                @endforelse
                            </div>
                        @else
                            @php($tipoHtml = ['date' => 'date', 'number' => 'number', 'url' => 'url'][$campo['tipo']] ?? 'text')
                            <input type="{{ $tipoHtml }}" id="{{ $nombre }}" name="{{ $nombre }}" value="{{ $campo['tipo'] === 'date' && $actual ? \Illuminate\Support\Carbon::parse($actual)->toDateString() : $actual }}"
                                   class="form-control @error($nombre) is-invalid @enderror">
                        @endif
                        @if (! empty($campo['ayuda']))<div class="form-text">{{ $campo['ayuda'] }}</div>@endif
                        @error($nombre)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @error($nombre.'.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>
            @endforeach
        </div>
        <div class="card-footer d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.catalogos.index', $slug) }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
