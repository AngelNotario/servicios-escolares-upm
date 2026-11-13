@props([
    'nombre',
    'etiqueta',
    'tipo' => 'text',
    'requerido' => false,
    'valor' => null,
    'ayuda' => null,
    'columnas' => 'col-md-4',
])

{{-- Campo de formulario Bootstrap con etiqueta, valor anterior y error de validación. --}}
<div class="{{ $columnas }}">
    <label for="{{ $nombre }}" class="form-label">
        {{ $etiqueta }} @if ($requerido)<span class="text-danger">*</span>@endif
    </label>
    <input
        type="{{ $tipo }}"
        id="{{ $nombre }}"
        name="{{ $nombre }}"
        value="{{ old($nombre, $valor) }}"
        @if ($requerido) required @endif
        @if ($ayuda) aria-describedby="{{ $nombre }}-ayuda" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($nombre)]) }}
    >
    @if ($ayuda)
        <div id="{{ $nombre }}-ayuda" class="form-text">{{ $ayuda }}</div>
    @endif
    @error($nombre)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
