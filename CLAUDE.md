# CLAUDE.md · Sistema de Servicios Escolares (UPM)

Guía para agentes de IA y personas que trabajan en este repositorio. Léela completa antes de cambiar código.
Todo se escribe **en español**: documentación, textos de la interfaz, comentarios y commits.

## Qué es
Sistema institucional del Departamento de Servicios Escolares de la **Universidad Politécnica Mesoamericana (UPM)**,
desarrollado en residencia profesional (TecNM Tuxtla) y asesorado por el Departamento de Informática Institucional (DII).
Tres ejes: **ingreso**, **reinscripción** y **calificaciones** (promovido / no promovido).

| Módulo | Qué cubre | Carpeta |
|---|---|---|
| M1 Solicitudes | Solicitud de ingreso, folio, documentos del aspirante | `src/app/Modules/Solicitudes` |
| M2 Validación académica | Bandeja y reglas de validación (Sprint 4) | `src/app/Modules/ValidacionAcademica` |
| M3 Seguimiento | Panel del alumno, trámites, perfil, historial académico | `src/app/Modules/Seguimiento` |
| M4 Documentos e indicadores | Revisión de documentos, emisión verificable (SHA-256), tablero | `src/app/Modules/Documentos`, `Indicadores` |
| Académico (doc 13) | Portal docente, calificaciones, créditos, situación académica | `src/app/Modules/Academico` |
| Seguridad (doc 14) | Bitácora de cambios | `src/app/Modules/Seguridad` |
| Administración (doc 15) | Configuración: programas, modalidades, periodos, convocatorias, documentos, formatos, parámetros | `src/app/Modules/Administracion` |
| Núcleo | Trámite, folio `SE-AAAA-XXXX`, 7 estados, historial, contratos | `src/app/Core` |

Responsables: Ángel Eduardo Notario Posadas (M2, M4 y, desde nov 2026, también M1 y M3) y José Alberto Hernández Silva (M1, M3).

## Dónde está cada cosa
- `src/` — aplicación **Laravel 13** (PHP 8.3 en Docker), PostgreSQL 16, Blade + Bootstrap 5 + JavaScript (fetch) + Vite.
- `docs/desarrollo.md` — cómo levantar el entorno y cómo llega un cambio al sitio (lo mantiene DII).
- `docs/sistema/` — **fuente de verdad del sistema**: plan (03), modelo de datos (04), estados y folio (05), roles (06),
  contrato entre módulos (07), módulos (08–10), calificaciones (13), seguridad (14), respuestas de Servicios Escolares (16), decisiones (`decisiones/ADR-*`),
  preguntas abiertas con el área (`levantamiento/pendientes-y-preguntas.md`) e integraciones (`integraciones/`).
- `docs/entregas/` — entregables (Entregable 0).
- `docs/prototipos/` — prototipos de pantallas de referencia.
- Raíz: `docker-compose*.yml`, `Makefile`, `deploy.sh` (infraestructura de DII; no cambiar sin acordarlo).

## Cómo se trabaja
Sin comandos: **`instalar.bat`** (Windows) o `./instalar.sh` (Linux/macOS) verifican e instalan Git y Docker,
levantan todo, migran, cargan la demostración, compilan estilos y comprueban que responde. Repetirlo es seguro.
En el entorno local, `vendor/` y `storage/framework` viven en volúmenes de Docker (no en la carpeta del equipo) y
OPcache está encendido: en Windows, leer archivos montados desde el contenedor es ~20 veces más lento.
Para instalar o quitar paquetes, `composer` se corre dentro del contenedor (`make dev-shell`).
```bash
make dev && make dev-init            # entorno local en http://localhost:8000 (Docker)
make artisan CMD="db:seed"           # en local: usuarios y datos de demostración (contraseña: password)
make test                            # PHPUnit contra PostgreSQL, base escolares_testing (se crea sola)
make lint                            # Pint
docker compose -f docker-compose.dev.yml exec app ./vendor/bin/phpstan analyse   # Larastan nivel 5
```
- **Se trabaja directo en `main`** (ADR-008, decisión del residente desde el 07/12/2026). `main` **se despliega solo** en el
  entorno de pruebas (`escolares.upm.edu.mx`) en ≤ 3 minutos: `composer install`, `migrate --force`, assets, *smoke test* y
  reversión si falla. Por eso **solo se sube trabajo verificado** (sección «Antes de dar algo por terminado»).
- El despliegue corre migraciones pero **no** seeders: los datos base (roles, permisos, catálogos) van en migraciones que
  llaman a seeders idempotentes (`2026_11_18_100000_datos_base_del_sistema`, `2026_12_07_100000_roles_docente…`).
  El primer administrador se crea en `/instalacion` desde el navegador.
- Las migraciones **no se revierten solas** en el servidor. Una migración ya aplicada no se edita: se corrige con otra.

## Reglas confirmadas (doc 16) y diseño configurable (ADR-007, doc 15)
El 11/12/2026 Servicios Escolares respondió las preguntas clave y entregó las *Normas generales* del Subsistema Tecnológico,
el reporte de claves de la DGP y el concentrado DSE-RG-14: escala 0 o de 7 a 10 (un decimal), no promovido con 4 asignaturas
adeudadas (baja o repetir), corrección docente → SAC → Servicios Escolares, motivo obligatorio al cancelar, plazos de 1 a 3 días
hábiles, matrícula al cumplir requisitos, inscripción en línea y presencial, 6 meses para el certificado, periodo `AA-N`.
Lo que no se confirmó sigue siendo **sujeto a cambios estructurales y de diseño**. Por eso, todo lo que cambia por ciclo o puede corregirse (oferta, modalidades, periodos,
convocatorias, documentos solicitados, formatos, enlaces, umbrales) es **catálogo o parámetro editable en `/admin`**, con bitácora,
y no texto fijo en vistas ni constantes en código. Un catálogo nuevo se agrega como definición en
`app/Modules/Administracion/Catalogos.php` + migración + prueba. Lo que el sitio no dice no se inventa: va a `P#`.

## Reglas no negociables
1. **No inventar reglas de negocio.** Lo pendiente de confirmar con Servicios Escolares (`P#` en
   `levantamiento/pendientes-y-preguntas.md`) se implementa como parámetro o clase aislada con `TODO(levantamiento P#)`
   y una prueba que documente el supuesto, o no se implementa.
2. **Umbrales y plazos académicos** (escala, mínima aprobatoria, reprobadas, días, edad…) viven en `parametros_academicos`,
   nunca fijos en el código. Si un parámetro no tiene valor, la función que lo necesita se deshabilita con un mensaje claro.
3. Reglas en el **servidor** (servicios, FormRequests, Policies); controladores delgados.
4. El estado de un trámite solo cambia con `TramiteEstadoService` (transacción + historial + evento). 7 estados (doc 05).
5. Un módulo no usa modelos de otro: usa `app/Core/Contracts`, eventos o modelos compartidos en `app/Models`.
   Cambios a `app/Core` se señalan en el PR.
6. El código pregunta por **permisos**, nunca por roles (`$user->can(Permiso::X->value)`, `@can`, `permission:`).
   La matriz vive en `app/Core/Enums/Rol.php`; cambiarla obliga a actualizar el doc 06 y agregar una migración que resincronice.
7. **Una sola base de datos** (ADR-005). Integridad también en la BD (`CHECK`, FK `RESTRICT`, únicos), con los valores en la migración.
8. Archivos de expedientes y documentos en disco **privado** (`local` → `storage/app/private`), nunca en `public/`.
9. **Trazabilidad** (doc 14): todo cambio sensible pasa por `BitacoraCambios` dentro de la misma transacción.
10. Datos personales mínimos; **sin datos reales** en seeders ni pruebas. Los seeders `Demo*` solo corren en `APP_ENV=local`.
11. VM limitada (ADR-006): sin servicios extra (Redis, etc.); caché, sesiones y colas en la base; consultas indexadas y paginadas.
12. Todo el repositorio usa **fin de línea LF** (`.gitattributes`), salvo `.bat`/`.ps1`; `package.json` fija
    `"name": "app"` para que npm no reescriba el lock en el servidor (eso detenía el despliegue automático).
13. **No se versionan** `src/.env`, `vendor/`, `node_modules/`, `public/build/`, ni binarios (PDF, DOC, XLS, PPT, ZIP).
    Imágenes nuevas en `.webp`.
14. Paquetes nuevos (`composer require`, `npm install`) solo con justificación en el PR. `composer.json` fija
    `platform.php` 8.3.6 para que el lock coincida con la imagen del servidor.
15. PostgreSQL real en pruebas (no SQLite). Pint y Larastan limpios antes de pedir revisión.

## Antes de dar algo por terminado
- Correr `make test`, `make lint` y Larastan, y **leer la salida**. No afirmar que algo funciona sin evidencia.
- Si hay migración: probarla desde cero (`make dev-reset`) y encima del esquema actual de `main`.
- Probar la pantalla a mano (o con un recorrido automatizado) con las cuentas demo.
- Actualizar el documento afectado de `docs/sistema/`, marcar el avance en `03-plan-desarrollo.md` y cerrar o anotar
  preguntas en `pendientes-y-preguntas.md`. Una decisión nueva lleva ADR.
- Al integrar trabajo hecho fuera del repositorio, registrar qué llegó, cómo quedó y por qué en `docs/sistema/integraciones/`.
- Al depurar: reportar como causa solo lo comprobado; separar lo verificado de lo supuesto.

## Commits y pull requests
- Mensajes en español, en presente, con qué cambió y por qué; si aplica, la tarea (`[S1-05]`).
- **Sin líneas de coautoría de herramientas de IA** (`Co-Authored-By`, `Claude-Session` u otras).
- El PR usa la plantilla de `.github/pull_request_template.md` (cómo probarlo, lista de verificación).

## Cuentas de demostración (solo local, contraseña `password`)
`aspirante@demo.test` (solicitud desde cero) · `alumno@demo.test` (DEMO0001) · `docente@demo.test` (Mis grupos) ·
`control.escolar@demo.test` (bandeja, ventanilla, actas) · `secretaria.academica@demo.test` (visto bueno de correcciones, revocación) ·
`admin@demo.test` (configuración) · `exposicion01…50@demo.test` (aspirantes con trámite y documentos). En local hay un periodo
27-1 con la reinscripción abierta para probarla con `alumno@demo.test`. CURP ficticia válida para pruebas: `PEPJ900101HCSRRN02` (01/01/1990, hombre).

## Estado (11/12/2026)
- Se trabaja directo en `main` (ADR-008). Los tres ejes funcionan de punta a punta:
  **ingreso** (solicitud en línea o en ventanilla → revisión de documentos → matrícula, con inscripción condicionada),
  **reinscripción** (solicitud y documentos → validación → siguiente cuatrimestre) y **calificaciones** (captura docente →
  cierre de acta → corrección en tres pasos → situación académica y resolución de no promovidos).
- Bandeja de trámites con plazos en días hábiles, constancias con folio, QR y SHA-256 y verificación pública (`/verificar`),
  configuración en `/admin`, indicadores y bitácora de cambios.
- Pendiente: P43–P46 (formato de matrícula, carta del tutor, días inhábiles, quién más valida), materias de los planes,
  regularización/extraordinario, formato 911, bitácoras de autenticación y accesos.
  Preguntas: `docs/sistema/levantamiento/pendientes-y-preguntas.md`.
