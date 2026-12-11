# Documentación — Sistema de Servicios Escolares (UPM)

> **Ubicación (13/11/2026):** esta documentación se trajo del repositorio de trabajo
> `AngelNotario/servicios-escolares-upm` al repositorio institucional. El código Laravel vive en `src/`.
> Cómo levantar el entorno y cómo se despliega: [`docs/desarrollo.md`](../desarrollo.md) y el `README.md` de la raíz.
> Los runbooks de `infra/` (CT en Proxmox, subdominio, CI y despliegue propios) quedan **como referencia**:
> el entorno real ya existe (CT 100, Docker Compose, Cloudflare Tunnel y despliegue automático desde `main`).
> **Puesta en marcha sin comandos:** el despliegue carga solo los roles, permisos y catálogos base
> (migración `datos_base_del_sistema`). El primer administrador se crea desde el navegador en
> `/instalacion` (aparece un aviso en el login mientras no exista ninguno; luego la pantalla desaparece).
> Las rutas de código que mencionan los documentos (`app/…`, `database/…`) son relativas a `src/`.

Fuente de verdad del proyecto. Todo lo que diga "PENDIENTE DE LEVANTAMIENTO" no se programa como regla definitiva hasta confirmarlo con Servicios Escolares (S1-10).

| # | Documento | Tarea Notion | Estado |
|---|-----------|--------------|--------|
| 00 | [Visión y alcance](00-vision-alcance.md) | — | Borrador |
| 01 | [Arquitectura](01-arquitectura.md) | — | Vigente |
| 02 | [Estructura del proyecto (carpetas)](02-estructura-proyecto.md) | S2-05 | Implementada |
| 03 | [Plan de desarrollo por sprints](03-plan-desarrollo.md) · [orden v3 del equipo](03-plan-desarrollo-v3.md) | — | **v2 (22/10/2026)** + avance 07/12/2026 |
| 04 | [Modelo de datos (ER)](04-modelo-datos.md) | S1-05 | **Base única completa (42 tablas)** · detalles P14, P24, P29 |
| 05 | [Estados del trámite y folio](05-tramite-estados-y-folio.md) | S1-02, S1-03 | 7 estados implementados y probados · falta P13, P17, P18 |
| 06 | [Roles y permisos](06-roles-permisos.md) | S1-04 | Implementado y probado, con rol docente (07/12) · falta P8, P34 |
| 07 | [Contrato entre módulos](07-contrato-modulos.md) | S1-06 | Interfaces en código · acordar con M1/M3 |
| 08 | [Módulo 2 · Validación académica](08-validacion-academica.md) | S1-07, S1-09 | Esperando levantamiento (P10, P11) |
| 09 | [Módulo 4 · Documentos y verificación](09-documentos-verificacion.md) | S1-08, S1-11 | Flujo diseñado · RENAPO investigado |
| 10 | [Módulo 4 · Indicadores](10-indicadores.md) | — | Tablero inicial implementado (07/12) · lista oficial pendiente (P5) |
| 11 | [Convenciones de código y Git](11-convenciones.md) | S2-04 | Vigente |
| 12 | [Entorno local](12-entorno-local.md) | — | Vigente |
| 13 | [Calificaciones, créditos y regularidad](13-calificaciones-y-regularidad.md) | puntos 4, 11–13 | Captura docente, créditos y situación implementados (07/12) · escala P24 |
| 14 | [Seguridad y trazabilidad](14-seguridad-y-trazabilidad.md) | punto 15 | Bitácora de cambios implementada (07/12) · autenticación y accesos pendientes |
| 15 | [Diseño funcional provisional](15-diseno-funcional-provisional.md) | — | Configuración en `/admin`, oferta pública, inicio por perfil; lo confirmado pasó al doc 16 |
| 16 | [Respuestas de Servicios Escolares y cierre](16-respuestas-servicios-escolares.md) | — | **Implementado (11/12)**: bandeja, matrícula, ventanilla, reinscripción, constancias con QR, actas y correcciones · P43–P46 |

Infraestructura (`infra/`, la ejecuta DII):

| Runbook | Tarea | Estado |
|---|---|---|
| [CT en Proxmox](infra/S2-01-ct-proxmox.md) | S2-01 | Listo para ejecutar |
| [Subdominio con TLS](infra/S2-02-subdominio-tls.md) | S2-02 | Listo para ejecutar |
| [PostgreSQL producción + respaldos](infra/S2-03-postgresql-produccion.md) | S2-03 | SQL probado |
| [CI y despliegue](infra/S2-04-despliegue.md) | S2-04 | Superado: CI en `.github/workflows/ci.yml` y despliegue automático del CT 100 |
| [Padrón solo lectura](infra/S2-06-padron-solo-lectura.md) | S2-06 | Superado por ADR-005 (base única) |
| [Requisitos de la VM](infra/requisitos-vm.md) | ADR-006 | Propuesta para DII |

Carpetas:
- `integraciones/` — registro de cada integración de trabajo externo al repositorio (qué llegó, cómo quedó y por qué). [07/12/2026: avances v3/v4 del equipo](integraciones/2026-12-07-avances-v3-v4.md).
- `levantamiento/` — guion de entrevista, plantilla de minuta, preguntas abiertas (P1–P46), registro de la visita del 22/10.
- `decisiones/` — ADR: 001 monolito modular · 002 folio + SHA-256 · 003 Laravel 13 / PHP 8.4 · 004 siete estados · 005 una sola base de datos · 006 VM limitada y migrable · 007 diseño provisional configurable · 008 trabajo directo en `main`.
- `infra/` — runbooks y SQL de infraestructura.

Regla: cuando cambie una decisión, se actualiza el doc **y** se agrega/edita un ADR. Nada se decide "solo en el chat".
