<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · Servicios Escolares UPM</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
<a class="visually-hidden-focusable" href="#contenido">Saltar al contenido</a>
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('portada') }}">Servicios Escolares · UPM</a>
        @auth
            <a class="btn btn-sm btn-outline-light" href="{{ route('inicio') }}">Ir a mi inicio</a>
        @else
            <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}">Entrar al sistema</a>
        @endauth
    </div>
</nav>
<main id="contenido">
    @yield('contenido')
</main>
</body>
</html>
