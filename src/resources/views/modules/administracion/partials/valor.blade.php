@php($valor = $registro->{$campo['nombre']} ?? null)
@switch($campo['tipo'])
    @case('bool')
        <span class="badge text-bg-{{ $valor ? 'success' : 'secondary' }}">{{ $valor ? 'Sí' : 'No' }}</span>
        @break
    @case('select')
        {{ $campo['opciones'][$valor] ?? ($valor ?? '—') }}
        @break
    @case('relacion')
        {{ $opciones[$campo['nombre']][$valor] ?? '—' }}
        @break
    @case('pivote')
        @php($ids = $seleccionados[$campo['nombre']][$registro->id] ?? [])
        @if ($ids === [])
            <span class="text-warning-emphasis">Ninguna</span>
        @else
            {{ collect($ids)->map(fn ($i) => $opciones[$campo['nombre']][$i] ?? $i)->implode(', ') }}
        @endif
        @break
    @case('date')
        {{ $valor ? \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y') : '—' }}
        @break
    @default
        @if ($valor === null || $valor === '')
            <span class="text-body-tertiary">—</span>
        @else
            {{ \Illuminate\Support\Str::limit((string) $valor, 80) }}
        @endif
@endswitch
