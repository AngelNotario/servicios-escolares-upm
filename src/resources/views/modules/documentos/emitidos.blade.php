@extends('layouts.app')

@section('titulo', 'Documentos emitidos')

@section('contenido')
    <x-encabezado-modulo seccion="Servicios Escolares" titulo="Documentos emitidos">
        Constancias con folio, código QR y huella SHA-256. Cualquiera puede verificarlas en {{ route('verificar') }}.
    </x-encabezado-modulo>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="card">
        <div class="card-body">
            @if ($emitidos->isEmpty())
                <p class="text-body-secondary mb-0">Aún no se han emitido documentos.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Folio</th><th>Documento</th><th>Solicitante</th><th>Emitido</th><th>Estado</th><th class="text-end"></th></tr></thead>
                        <tbody>
                        @foreach ($emitidos as $d)
                            <tr>
                                <td class="folio">{{ $d->folio }}</td>
                                <td>{{ $d->tipo === 'constancia_estudios' ? 'Constancia de estudios' : $d->tipo }}<div class="small"><a href="{{ route('verificar.mostrar', $d->codigo_verificacion) }}" target="_blank" rel="noopener">Ver verificación</a></div></td>
                                <td class="small">{{ $d->solicitante }}</td>
                                <td class="small">{{ \Illuminate\Support\Carbon::parse($d->emitido_at)->timezone(config('escolares.zona_horaria'))->format('d/m/Y H:i') }} · {{ $d->emisor }}</td>
                                <td>@if ($d->revocado_at)<span class="badge text-bg-danger">Revocado</span><div class="small">{{ $d->motivo_revocacion }}</div>@else<span class="badge text-bg-success">Vigente</span>@endif</td>
                                <td class="text-end">
                                    @if (! $d->revocado_at)
                                        @can('documentos.revocar')
                                            <details>
                                                <summary class="btn btn-sm btn-outline-danger">Revocar</summary>
                                                <form method="POST" action="{{ route('documentos.emitidos.revocar', $d->codigo_verificacion) }}" class="mt-1" style="min-width: 14rem">
                                                    @csrf
                                                    <input type="text" name="motivo" required maxlength="500" class="form-control form-control-sm mb-1" placeholder="Motivo" aria-label="Motivo de la revocación">
                                                    <button class="btn btn-sm btn-danger w-100">Confirmar</button>
                                                </form>
                                            </details>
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
    <div class="mt-3">{{ $emitidos->links() }}</div>
@endsection
