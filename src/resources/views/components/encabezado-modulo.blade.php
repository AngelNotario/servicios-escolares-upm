@props(['seccion' => 'Servicios Escolares', 'titulo'])

{{-- Encabezado de módulo con el estilo del demo v4 (fondo degradado institucional). --}}
<header class="encabezado-modulo mb-4">
    <div class="small text-uppercase encabezado-modulo__seccion">UPM · {{ $seccion }}</div>
    <h1 class="h2 mt-2 mb-1">{{ $titulo }}</h1>
    @if (trim($slot) !== '')
        <p class="mb-0">{{ $slot }}</p>
    @endif
</header>
