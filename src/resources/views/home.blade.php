<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Servicios Escolares · UPM</title>
    <meta name="description" content="Entorno de pruebas del sistema de Servicios Escolares de la Universidad Politécnica Mesoamericana.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="upm-page">

    <header class="upm-topbar">
        <div class="upm-wrap upm-topbar__inner">
            <div class="upm-brand">
                <span class="upm-brand__mark" aria-hidden="true">UPM</span>
                <span class="upm-brand__text">
                    <strong>Servicios Escolares</strong>
                    <small>Universidad Politécnica Mesoamericana</small>
                </span>
            </div>
            <span class="upm-tag">Entorno de pruebas</span>
        </div>
    </header>

    <main class="upm-wrap upm-main">

        <section class="upm-hero">
            <p class="upm-eyebrow">Sistema en construcción</p>
            <h1>Servicios Escolares, construido en clase y para la escuela</h1>
            <p class="upm-lead">
                Este es el entorno donde los alumnos de residencias construyen el sistema
                que usará el departamento: alumnado, inscripciones, documentos y reportes.
                Todo lo que se publica aquí pasó por revisión y se desplegó solo.
            </p>
            <div class="upm-actions">
                <a class="upm-btn upm-btn--primary" href="{{ route('login') }}">
                    Entrar al sistema
                </a>
                <a class="upm-btn" href="{{ route('oferta') }}">
                    Oferta y convocatorias
                </a>
                <a class="upm-btn" href="https://github.com/dsdelao/escolares">
                    Ver el repositorio
                </a>
                <a class="upm-btn" href="#como">Cómo participar</a>
            </div>
            <dl class="upm-facts">
                <div>
                    <dt>Stack</dt>
                    <dd>Laravel 13 · PostgreSQL 16</dd>
                </div>
                <div>
                    <dt>Despliegue</dt>
                    <dd>Automático, en menos de 3 minutos</dd>
                </div>
                <div>
                    <dt>Estado</dt>
                    <dd>Módulos en pruebas</dd>
                </div>
            </dl>
        </section>

        <section class="upm-section" aria-labelledby="modulos">
            <div class="upm-section__head">
                <h2 id="modulos">Módulos</h2>
                <p>Lo que el departamento necesita, en el orden en que se va a construir.</p>
            </div>
            <ul class="upm-grid">
                @foreach ([
                    ['Alumnos', 'Padrón con matrícula, carrera, cuatrimestre, sistema y estatus.'],
                    ['Inscripciones', 'Aspirantes, requisitos, documentos y grupo asignado.'],
                    ['Reinscripciones', 'Continuidad por cuatrimestre y control de pagos.'],
                    ['Documentos', 'Constancias, credenciales y entrega de documentos.'],
                    ['Reportes', 'Indicadores de matrícula, altas, bajas y titulación.'],
                ] as [$nombre, $descripcion])
                    <li class="upm-card">
                        <div class="upm-card__head">
                            <h3>{{ $nombre }}</h3>
                            <span class="upm-status">{{ $nombre === "Reinscripciones" ? "Pendiente" : "En pruebas" }}</span>
                        </div>
                        <p>{{ $descripcion }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="upm-section" id="como" aria-labelledby="participar">
            <div class="upm-section__head">
                <h2 id="participar">Cómo participar</h2>
                <p>Nadie edita el servidor. Todo entra por Git y se revisa antes de integrarse.</p>
            </div>
            <ol class="upm-steps">
                <li>
                    <h3>Clona y levanta el entorno</h3>
                    <p>Necesitas Git y Docker. La base de datos y PHP corren en contenedores.</p>
                    <pre><code>git clone git@github.com:dsdelao/escolares.git
cd escolares
make dev-init
make dev</code></pre>
                </li>
                <li>
                    <h3>Trabaja en una rama</h3>
                    <p>Un cambio, una rama. Nada directo sobre <code>main</code>.</p>
                    <pre><code>git switch -c feat/alumnos</code></pre>
                </li>
                <li>
                    <h3>Manda el pull request</h3>
                    <p>Otra persona lo revisa. Al fusionarse, el sitio de pruebas se actualiza solo.</p>
                    <pre><code>git push -u origin feat/alumnos</code></pre>
                </li>
            </ol>
            <p class="upm-note">
                La guía completa está en <code>docs/desarrollo.md</code> y el primer
                entregable que deben llenar, en <code>docs/entregable-0.md</code>.
            </p>
        </section>

    </main>

    <footer class="upm-footer">
        <div class="upm-wrap upm-footer__inner">
            <p>Universidad Politécnica Mesoamericana · Servicios Escolares</p>
            <p class="upm-footer__meta">Entorno de pruebas · CT 100 · no usar con datos reales</p>
        </div>
    </footer>

</body>
</html>
