@if ($tramites->isEmpty())
    <p class="text-body-secondary mb-0">Todavía no tienes trámites.</p>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr><th>Folio</th><th>Trámite</th><th>Fecha</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
            @foreach ($tramites as $tramite)
                <tr>
                    <td class="folio">{{ $tramite->folio }}</td>
                    <td>{{ $tramite->tipo->nombre }}</td>
                    <td class="text-nowrap">{{ $tramite->created_at->timezone(config('escolares.zona_horaria'))->format('d/m/Y') }}</td>
                    <td><span class="badge text-bg-{{ $tramite->estado->color() }}">{{ $tramite->estado->etiqueta() }}</span></td>
                    <td class="text-end"><a href="{{ route('alumno.tramites.show', $tramite) }}" class="btn btn-sm btn-outline-primary">Ver</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
