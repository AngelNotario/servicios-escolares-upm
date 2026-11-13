# 02 · Estructura del proyecto

Repo: `C:\xampp\htdocs\UPM\servicios-escolares` (Laravel 13, PHP 8.4). Creado en S2-05; esta estructura **ya existe**. Lo marcado *(Sprint N)* se crea en ese sprint.

```
servicios-escolares/
├── app/
│   ├── Actions/Fortify/                   ← publicado por Fortify (contraseñas)
│   ├── Console/Commands/
│   │   └── ProbarConexionPadron.php       ← php artisan padron:probar (S2-06)
│   ├── Core/                              ← compartido; cambios con revisión de ambos residentes
│   │   ├── Contracts/                     ← PadronAlumnos, ValidacionAcademica, EmisionDocumento (doc 07)
│   │   ├── Dto/                           ← AlumnoPadron, CalificacionPadron, ResultadoValidacion, DocumentoEmitidoDto
│   │   ├── Enums/                         ← EstadoTramite, EjeTramite, Permiso, Rol, EstatusAcademico
│   │   ├── Events/                        ← TramiteCambioEstado
│   │   ├── Exceptions/                    ← TransicionInvalidaException
│   │   ├── Models/                        ← Tramite, TipoTramite, TramiteHistorial
│   │   ├── Padron/                        ← FakePadronAlumnos, PadronAlumnosBaseDatos
│   │   ├── Services/                      ← FolioService, TramiteEstadoService
│   │   └── Support/                       ← Curp (Sprint 4)
│   ├── Http/Controllers/                  ← Controller, InicioController
│   ├── Models/User.php                    ← HasRoles (spatie)
│   ├── Modules/
│   │   ├── Solicitudes/                   ← M1 · José Alberto (vacío)
│   │   ├── Seguimiento/                   ← M3 · José Alberto (vacío)
│   │   ├── ValidacionAcademica/           ← M2 · Ángel
│   │   │   ├── Http/Controllers/BandejaController.php
│   │   │   ├── routes.php                 ← /validacion, validacion.*
│   │   │   ├── Rules/{Contracts,Ingreso,Reinscripcion}/   (Sprint 3)
│   │   │   ├── Services/ValidacionAcademicaService.php    (Sprint 3)
│   │   │   └── Models/, Policies/, Http/Requests/         (Sprint 3)
│   │   ├── Documentos/                    ← M4 · Ángel  → /documentos, documentos.*
│   │   └── Indicadores/                   ← M4 · Ángel  → /indicadores, indicadores.*
│   └── Providers/
│       ├── AppServiceProvider.php         ← vistas Fortify, modo estricto, proxies de confianza
│       ├── CoreServiceProvider.php        ← bindings, conexiones padron y pgsql_migraciones
│       ├── FortifyServiceProvider.php     ← publicado por Fortify (rate limit del login)
│       └── ModulesServiceProvider.php     ← carga app/Modules/*/routes.php con web + auth
├── config/
│   ├── escolares.php                      ← zona horaria, folio, proxies, usuario de migraciones
│   ├── padron.php                         ← driver fake|db y conexión de solo lectura
│   ├── fortify.php                        ← sin registro público; reset y cambio de contraseña
│   └── permission.php                     ← spatie
├── database/
│   ├── migrations/                        ← core_* (2026_10_09_0001xx–0004xx) + users/cache/jobs + Fortify + permisos
│   ├── seeders/                           ← RolesPermisosSeeder (idempotente), UsuariosDemoSeeder (solo local)
│   ├── factories/                         ← UserFactory, TipoTramiteFactory
│   └── sql/views/                         ← vw_ind_*.sql (Sprint 6)
├── lang/es/                               ← auth, passwords, pagination
├── resources/
│   ├── views/
│   │   ├── layouts/                       ← app (personal, menú por permisos), guest (login)
│   │   ├── auth/                          ← login, forgot-password, reset-password (Bootstrap)
│   │   ├── components/en-construccion.blade.php
│   │   ├── inicio.blade.php
│   │   └── modules/{validacion,documentos,indicadores}/index.blade.php
│   ├── js/
│   │   ├── app.js                         ← Bootstrap + window.http
│   │   ├── lib/http.js                    ← fetch con CSRF y errores normalizados
│   │   └── modules/                       ← validacion.js, documentos.js, indicadores.js (por sprint)
│   └── scss/app.scss                      ← Bootstrap 5.3 + variables (color provisional, P15)
├── routes/web.php                         ← / → /inicio; las rutas de módulos van en app/Modules
├── scripts/desplegar.sh                   ← despliegue en el CT (S2-04)
├── storage/app/private/                   ← expedientes y documentos emitidos (NUNCA public)
├── tests/
│   ├── Unit/Core/EstadoTramiteTest.php
│   ├── Feature/Core/                      ← Folio, FolioConcurrencia, TramiteEstadoService, PadronAlumnos
│   ├── Feature/Auth/AutenticacionTest.php
│   └── Feature/Seguridad/AccesoPorRolTest.php
├── docs/                                  ← esta carpeta
├── .github/workflows/                     ← ci.yml, deploy.yml
├── phpstan.neon, pint.json, phpunit.xml (PostgreSQL), .env.example
└── package.json                           ← bootstrap, @popperjs/core, sass, vite
```

## Reglas de la estructura
- Cada módulo registra sus rutas con prefijo, nombre y middleware de permiso en su `routes.php`; `ModulesServiceProvider` les agrega `web` + `auth`.
- Un módulo **no** importa modelos de otro módulo: usa `app/Core/Contracts` o eventos.
- Vistas de módulo: `modules.<modulo>.<vista>`.
- Migraciones con prefijo de módulo en el nombre: `core_`, `m1_`, `m2_`, `m3_`, `m4_`.
- Cada residente toca solo sus módulos; `app/Core` por PR revisado por ambos.
- Archivos publicados por paquetes (`Actions/Fortify`, `config/permission.php`, migración `passkeys` de Fortify) se dejan como vienen salvo necesidad. La tabla `passkeys` queda creada pero la función está desactivada.
