<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Oferta y convocatorias · Servicios Escolares UPM</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
<a class="visually-hidden-focusable" href="#contenido">Saltar al contenido</a>
<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('portada') }}">Servicios Escolares · UPM</a>
        @auth
            <a class="btn btn-sm btn-outline-light" href="{{ route('inicio') }}">Ir a mi inicio</a>
        @else
            <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}">Entrar al sistema</a>
        @endauth
    </div>
</nav>

<main id="contenido" class="container pb-5">
    <x-encabezado-modulo seccion="Universidad Politécnica Mesoamericana" titulo="Oferta y convocatorias">
        Programas educativos, convocatoria de ingreso y formatos oficiales.
    </x-encabezado-modulo>

    <div class="alert alert-light small border">
        La información viene de los catálogos que administra Servicios Escolares. La inscripción y la reinscripción también
        se atienden de forma presencial en la oficina de enlace; ante cualquier duda, confirma con Servicios Escolares.
    </div>

    <section class="mb-4" aria-labelledby="programas">
        <h2 id="programas" class="h4 mb-3">Programas educativos</h2>
        @if ($programas->isEmpty())
            <p class="text-body-secondary">Aún no hay programas publicados.</p>
        @else
            <div class="row g-3">
                @foreach ($programas as $programa)
                    <div class="col-md-6 col-xl-4">
                        <article class="card h-100"><div class="card-body">
                            <div class="small text-uppercase text-body-secondary">{{ ['ingenieria' => 'Ingeniería', 'licenciatura' => 'Licenciatura', 'tsu' => 'Técnico Superior Universitario', 'posgrado' => 'Posgrado'][$programa->nivel] ?? $programa->nivel }}</div>
                            <h3 class="h6 mt-1">{{ $programa->nombre }}</h3>
                            @if ($programa->salida_tsu)
                                <p class="small mb-2">Salida TSU: <strong>{{ $programa->salida_tsu }}</strong></p>
                            @endif
                            @if (isset($modalidades[$programa->id]))
                                <p class="small mb-2">Modalidad: {{ $modalidades[$programa->id]->pluck('nombre')->implode(', ') }}</p>
                            @endif
                            @if ($programa->url_oficial)
                                <a href="{{ $programa->url_oficial }}" class="small" target="_blank" rel="noopener">Ver plan en el sitio oficial</a>
                            @endif
                        </div></article>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mb-4" aria-labelledby="convocatoria">
        <h2 id="convocatoria" class="h4 mb-3">Convocatoria de ingreso</h2>
        @if ($convocatoria === null)
            <p class="text-body-secondary">No hay una convocatoria registrada en el sistema. Consulta el sitio oficial de admisiones.</p>
        @else
            <article class="card"><div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <h3 class="h5 mb-1">{{ $convocatoria->nombre }}</h3>
                    <span class="badge text-bg-{{ $abierta ? 'success' : 'secondary' }} align-self-start">{{ $abierta ? 'Recepción abierta' : 'Recepción cerrada' }}</span>
                </div>
                <p class="small text-body-secondary">Periodo de ingreso: {{ $convocatoria->periodo->nombre }} ·
                    recepción del {{ $convocatoria->fecha_inicio->format('d/m/Y') }} al {{ $convocatoria->fecha_fin->format('d/m/Y') }}</p>
                @if ($convocatoria->descripcion)
                    <div class="mb-3" style="white-space: pre-line">{{ $convocatoria->descripcion }}</div>
                @endif
                @if ($documentos->isNotEmpty())
                    <h4 class="h6">Documentos que se solicitan</h4>
                    <ul class="small">
                        @foreach ($documentos as $documento)<li>{{ $documento->nombre }}</li>@endforeach
                    </ul>
                @endif
                <div class="d-flex flex-wrap gap-2">
                    @if ($abierta)<a href="{{ route('alumno.ingreso.create') }}" class="btn btn-primary btn-sm">Iniciar mi solicitud</a>@endif
                    @if ($convocatoria->url_oficial)<a href="{{ $convocatoria->url_oficial }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">Convocatoria en el sitio oficial</a>@endif
                </div>
            </div></article>
        @endif
    </section>

    <section aria-labelledby="formatos">
        <h2 id="formatos" class="h4 mb-3">Formatos y enlaces oficiales</h2>
        @forelse ($formatos as $categoria => $lista)
            <article class="card mb-3"><div class="card-body">
                <h3 class="h6">{{ $categoria }}</h3>
                <ul class="list-unstyled mb-0">
                    @foreach ($lista as $formato)
                        <li class="py-2 border-bottom">
                            <a href="{{ $formato->url }}" target="_blank" rel="noopener">{{ $formato->nombre }}</a>
                            <span class="badge text-bg-light">{{ $formato->tipo === 'formato' ? 'Formato' : 'Enlace' }}</span>
                            @if ($formato->clave)<span class="small folio text-body-secondary">{{ $formato->clave }}</span>@endif
                            @if ($formato->version)<span class="small text-body-secondary">· versión {{ $formato->version }}</span>@endif
                            @if ($formato->descripcion)<div class="small text-body-secondary">{{ $formato->descripcion }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </div></article>
        @empty
            <p class="text-body-secondary">Aún no hay formatos publicados.</p>
        @endforelse
    </section>
</main>
</body>
</html>
