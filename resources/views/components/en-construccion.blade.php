@props(['titulo', 'sprint'])

<h1 class="h3 mb-3">{{ $titulo }}</h1>
<div class="alert alert-info">
    Módulo en construcción. Su desarrollo está planeado para el <strong>{{ $sprint }}</strong>
    (ver <code>docs/03-plan-desarrollo.md</code>).
</div>
{{ $slot }}
