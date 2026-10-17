# Sistema de Servicios Escolares · UPM

Sistema institucional para el departamento de **Servicios Escolares** de la UPM, desarrollado como proyecto de **residencia profesional** (TecNM campus Tuxtla Gutiérrez) con la asesoría del Departamento de Informática Institucional (DII).

Ejes funcionales: **ingreso** (aspirantes aceptados), **reinscripción** (alumnos en tránsito) y **calificaciones** (estatus promovido / no promovido).

| Módulo | Responsable |
|---|---|
| 1 · Solicitudes, catálogo, folios y estados | José Alberto Hernández Silva |
| 2 · Validación académica | Ángel Eduardo Notario Posadas |
| 3 · Portal de seguimiento del alumno | José Alberto Hernández Silva |
| 4 · Documentos, verificación e indicadores | Ángel Eduardo Notario Posadas |

## Stack
- **Laravel 13** (PHP 8.4) · monolito modular (`app/Core` + `app/Modules/*`)
- **PostgreSQL** 16+ (local 18)
- Blade + **Bootstrap 5** + JavaScript (fetch) + Vite
- Autenticación con Laravel Fortify · roles y permisos con spatie/laravel-permission
- Pruebas con PHPUnit contra PostgreSQL real · Laravel Pint · Larastan

## Estado actual (16/10/2026)
- **Sprint 1 (levantamiento y diseño):** documentación de S1-01 a S1-10 en [`docs/`](docs/README.md) y entregables en Word en [`docs/entregas/sprint-1/`](docs/entregas/sprint-1/).
- **Sprint 2 (base técnica), adelantado:**
  - inicio de sesión;
  - 4 roles y 15 permisos;
  - núcleo de trámites, con folio único `SE-AAAA-XXXX`;
  - máquina de **7 estados**, con historial que no se puede modificar;
  - contrato con el padrón de alumnos, hoy con datos ficticios.
- **Verificación:** 100 pruebas automáticas en verde, Pint y Larastan (nivel 5) sin errores.

## Base de datos
- El esquema se crea con las **migraciones** de `database/migrations/` (fuente de verdad).
- `database/schema/servicios_escolares_esquema.sql` es una **referencia** del esquema generado (solo estructura, sin datos), exportada con `pg_dump --schema-only`.
- Modelo de datos y diagrama ER: [`docs/04-modelo-datos.md`](docs/04-modelo-datos.md).
- Ningún dato real de alumnos se guarda en el repositorio; los seeders solo crean roles y usuarios de demostración.

## Puesta en marcha (local)
Requisitos: PHP 8.3+ con `pdo_pgsql`, Composer 2, Node 20+, PostgreSQL 15+.

```bash
# 1. Base de datos (usuario se_app, bases se_local y se_testing)
psql -U postgres -h 127.0.0.1 -v pass=UNA_CONTRASENA -f database/schema/crear-bd-local.sql

# 2. Aplicación
composer install
cp .env.example .env        # poner DB_PASSWORD
php artisan key:generate
npm ci && npm run build
php artisan migrate --seed
php artisan serve           # http://127.0.0.1:8000
```

Usuarios de demostración (solo `APP_ENV=local`, contraseña `password`): `alumno@demo.test`, `control.escolar@demo.test`, `secretaria.academica@demo.test`, `admin@demo.test`.

Verificación antes de cada commit:
```bash
php vendor/bin/pint --test
php vendor/bin/phpstan analyse
php artisan test
```

## Documentación
| Tema | Documento |
|---|---|
| Índice general | [`docs/README.md`](docs/README.md) |
| Plan de desarrollo por sprints | [`docs/03-plan-desarrollo.md`](docs/03-plan-desarrollo.md) |
| Estados del trámite y folio | [`docs/05-tramite-estados-y-folio.md`](docs/05-tramite-estados-y-folio.md) |
| Roles y permisos | [`docs/06-roles-permisos.md`](docs/06-roles-permisos.md) |
| Decisiones de arquitectura (ADR) | [`docs/decisiones/`](docs/decisiones/) |
| Infraestructura (para DII) | [`docs/infra/`](docs/infra/) |

## Flujo de trabajo
Ramas `main` (estable), `develop` (integración) y `feature/<ID-Notion>-<descripción>`. Los commits siguen Conventional Commits con el ID de la tarea, por ejemplo `feat(core): ... [S1-03]`. Detalle en [`docs/11-convenciones.md`](docs/11-convenciones.md).
