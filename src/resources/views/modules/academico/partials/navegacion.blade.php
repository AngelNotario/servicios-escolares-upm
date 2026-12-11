{{-- Navegación entre las pantallas académicas del personal. --}}
<nav class="nav nav-pills flex-wrap gap-1 mb-4 small" aria-label="Gestión académica">
    <a @class(['nav-link', 'active' => request()->routeIs('academico.index')]) href="{{ route('academico.index') }}">Materias y calificaciones</a>
    <a @class(['nav-link', 'active' => request()->routeIs('academico.actas')]) href="{{ route('academico.actas') }}">Actas</a>
    @canany(['calificaciones.autorizar_correccion', 'calificaciones.aplicar_correccion'])
        <a @class(['nav-link', 'active' => request()->routeIs('academico.correcciones')]) href="{{ route('academico.correcciones') }}">Correcciones</a>
    @endcanany
    <a @class(['nav-link', 'active' => request()->routeIs('academico.situacion')]) href="{{ route('academico.situacion') }}">Alumnos no promovidos</a>
</nav>
