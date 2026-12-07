@extends('layouts.app')

@section('titulo', 'Bitácora de cambios')

@section('contenido')
    <x-encabezado-modulo seccion="Seguridad y trazabilidad" titulo="Bitácora de cambios">
        Quién modificó qué registro, cuándo, desde qué IP y con qué valores.
    </x-encabezado-modulo>

    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-auto">
            <label for="entidad" class="form-label small mb-1">Entidad</label>
            <select id="entidad" name="entidad" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Todas</option>
                @foreach ($entidades as $opcion)
                    <option value="{{ $opcion }}" @selected($entidad === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <section class="card">
        <div class="card-body">
            @if ($registros->isEmpty())
                <p class="text-body-secondary mb-0">Todavía no hay cambios registrados.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr><th>Fecha</th><th>Usuario</th><th>Entidad</th><th>Registro</th><th>Operación</th><th>Cambios</th><th>IP</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($registros as $registro)
                            @php($cambios = json_decode((string) $registro->cambios, true) ?: [])
                            <tr>
                                <td class="text-nowrap small">{{ \Illuminate\Support\Carbon::parse($registro->created_at)->timezone(config('escolares.zona_horaria'))->format('d/m/Y H:i:s') }}</td>
                                <td class="small">{{ $registro->usuario ?? 'Sistema' }}<div class="text-body-secondary">{{ $registro->email }}</div></td>
                                <td class="small">{{ $registro->entidad }}</td>
                                <td class="small">{{ $registro->entidad_id ?? '—' }}</td>
                                <td><span class="badge text-bg-secondary">{{ $registro->operacion }}</span></td>
                                <td class="small">
                                    @foreach ($cambios as $campo => $valor)
                                        <div>
                                            <strong>{{ str_replace('_', ' ', $campo) }}:</strong>
                                            @if (is_array($valor) && array_key_exists('nuevo', $valor))
                                                {{ $valor['anterior'] ?? '—' }} → {{ $valor['nuevo'] ?? '—' }}
                                            @else
                                                {{ is_scalar($valor) || $valor === null ? ($valor ?? '—') : json_encode($valor, JSON_UNESCAPED_UNICODE) }}
                                            @endif
                                        </div>
                                    @endforeach
                                    @if ($registro->motivo)<div class="text-body-secondary">{{ $registro->motivo }}</div>@endif
                                </td>
                                <td class="small folio">{{ $registro->ip ?? '—' }}</td>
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
