# 01 · Arquitectura

## Estilo
**Monolito modular en Laravel (MVC, 3 capas).** Una sola aplicación y una sola base PostgreSQL; cada módulo vive en su propia carpeta con su código, rutas, vistas y pruebas, para que 2+ desarrolladores trabajen sin pisarse. Ver [ADR-001](decisiones/ADR-001-monolito-modular-laravel.md).

```
 Navegador (personal / alumno)
   │  HTML5 + Blade + Bootstrap 5 + JS (fetch)
   ▼
 Laravel 13 (PHP 8.4)
   ├── Rutas web / rutas JSON internas
   ├── Middleware: auth, roles/permisos (spatie/laravel-permission)
   ├── Controladores delgados → Servicios (reglas de negocio) → Modelos Eloquent
   ├── Core compartido: Trámite, Folio, Máquina de estados, Historial, Roles
   ├── Módulos: Solicitudes(1) · Validación(2) · Seguimiento(3) · Documentos(4) · Indicadores(4)
   ├── Eventos de dominio (TramiteCambioEstado, DocumentoEmitido…) + colas
   └── Integraciones: DomPDF, código de barras/QR, CURP (local; RENAPO pendiente), correo institucional
   ▼
 PostgreSQL
   ├── Tablas por módulo (prefijo lógico), historial de estados, documentos, folios
   ├── Vistas SQL para indicadores
   └── Conexión de SOLO LECTURA al padrón de alumnos (S2-06, por VPN)
```

## Stack
| Capa | Elección | Motivo |
|---|---|---|
| Lenguaje | PHP 8.4 | Laravel 13 exige ≥ 8.3; misma versión en local y en Debian 13 (ADR-003) |
| Framework | Laravel 13 | MVC, migraciones, colas, pruebas |
| BD | PostgreSQL 16+ (local 18, CI 16) | Relacional, integridad, vistas, `FOR UPDATE` para folios |
| Front | Blade + Bootstrap 5 + JS vanilla (fetch) + Vite | Simple, sin SPA; validaciones sin recargar |
| Auth | Laravel Fortify (headless) + vistas Blade propias en Bootstrap | Login, reset de contraseña, 2FA opcional sin imponer Tailwind |
| Roles | spatie/laravel-permission | Roles + permisos finos, middleware y `@can` |
| PDF | barryvdh/laravel-dompdf | Constancias y expedientes |
| Códigos | picqer/php-barcode-generator, bacon/bacon-qr-code (o simplesoftwareio/simple-qrcode) | Código de barras / QR de verificación |
| Pruebas | PHPUnit con BD PostgreSQL de pruebas | CI verde antes de merge |
| Calidad | Laravel Pint, Larastan (nivel 5→) | Lint y análisis estático |
| CI/CD | GitHub Actions → despliegue al CT desde `main` | S2-04 |

## Principios
1. **Reglas de negocio en el servidor** (Services + FormRequests), nunca solo en el formulario.
2. **Controladores delgados**: validan entrada, llaman a un Service, devuelven vista/JSON.
3. **Toda transición de estado pasa por un único servicio** (`TramiteEstadoService`) que guarda historial (quién, cuándo, motivo) en la misma transacción.
4. **Los módulos se hablan por contratos** (interfaces en `app/Core/Contracts`) y eventos, no tocando tablas ajenas directamente. Ver [07](07-contrato-modulos.md).
5. **Indicadores desde la BD** (vistas SQL / consultas), sin doble captura.
6. **Auditoría**: cambios de estado, verificaciones documentales y emisiones quedan registrados.
7. **Archivos en disco privado** (`storage/app/private`), nunca en `public/`; se sirven por controlador con autorización.

## Entornos
| Entorno | Dónde | BD |
|---|---|---|
| Local | Windows, PHP 8.4 en `C:\php84`, `php artisan serve` + PostgreSQL 18 | `se_local` / `se_testing` |
| Pruebas/CI | GitHub Actions (servicio postgres) | `se_testing` |
| Producción | CT LXC en Proxmox, `servicios-escolares.upm.edu.mx` | usuario con mínimos privilegios + respaldos (S2-03) |

## Actualización 22/10/2026 (visita a la UPM)
- **Portales en la misma aplicación:** grupos de rutas `/alumno`, `/escolares`, `/docentes` y `/admin`, cada uno con su layout, menú y permisos; `/verificar` es público. Un solo login (Fortify); el portal se elige por rol.
- **Dos bases de datos (ADR-005):** conexión `pgsql` (propia) y conexión `institucional` (datos del alumno, hoy el esquema `institucional` de la misma base). El acceso institucional es solo mediante contratos en `app/Core/Contracts`.
- **VM limitada (ADR-006):**
  - Docker Compose con PHP-FPM, nginx y PostgreSQL opcional, sin Redis;
  - caché, sesiones y colas en la base de datos;
  - un solo proceso programado (`schedule:run`) para alertas, colas y resúmenes de métricas.
- **Nuevos módulos:**
  - `Seguridad` (bitácoras, doc 14);
  - `Academico` (catálogos, calificaciones y regularidad, doc 13);
  - `Alertas`;
  - `Formatos` (911 y otros versionados).
