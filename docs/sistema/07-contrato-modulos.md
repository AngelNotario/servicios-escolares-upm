# 07 · Contrato entre módulos (S1-06)

**Estado:** contratos **escritos en código** (`app/Core/Contracts`). Propuesta para acordar con José Alberto (M1/M3) antes del Sprint 3.

Como es un monolito, los módulos se comunican por **interfaces PHP** (llamadas síncronas) y **eventos** (reacciones). Los endpoints JSON son para el JavaScript del navegador, no para que un módulo llame a otro.

## Flujo extremo a extremo
```
M1 Solicitudes ──TramiteEstadoService::iniciar()──▶ Trámite [recibido] + folio
        │ evento TramiteCambioEstado
        ▼
M2 Validación ──cambiar(en_revision)──▶ ValidacionAcademicaContract::evaluar() ──▶ aprueba ─┐   rechaza ─▶ [rechazado]
        │  falta dato: cambiar(espera_informacion, «qué falta») ──▶ M3 avisa al alumno            │
        ◀── alumno completa (M3): cambiar(en_revision) ──────────────────────────────────────      ▼
M4 Documentos ◀── EmisionDocumentoContract::emitir() ──▶ PDF + SHA-256 ──▶ cambiar(listo_para_entrega) ──▶ cambiar(entregado)
Cancelación (provisional P17): cambiar(cancelado) desde recibido / en_revision / espera_informacion
M3 Seguimiento ◀── lee estado + historial (solo lectura)
M4 Indicadores ◀── lee vistas SQL (solo lectura)
```

## Interfaces
| Contrato | Archivo | Implementa | Estado |
|---|---|---|---|
| Estados y folio | `app/Core/Services/TramiteEstadoService.php` | Core | **Hecho** (S2-05) |
| `PadronAlumnosContract` | `app/Core/Contracts/` | `FakePadronAlumnos` / `PadronAlumnosBaseDatos` | **Fake hecho**; real bloqueado por P9 (S2-06) |
| `ValidacionAcademicaContract::evaluar(Tramite): ResultadoValidacion` | `app/Core/Contracts/` | M2 | Sprint 3 |
| `EmisionDocumentoContract::emitir / verificarPorCodigo / verificarPorArchivo` | `app/Core/Contracts/` | M4 | Sprint 5 |

DTOs inmutables (`readonly`) en `app/Core/Dto`: `AlumnoPadron`, `CalificacionPadron`, `ResultadoValidacion`, `DocumentoEmitidoDto`.
Los *bindings* viven en `CoreServiceProvider`. En pruebas se usan *fakes*.

## Eventos
| Evento | Lo dispara | Payload | Escuchan |
|---|---|---|---|
| `TramiteCambioEstado` | `TramiteEstadoService` (después del commit) | tramiteId, folio, de, a, usuarioId, motivo | M3 (notificar alumno; en `espera_informacion` el motivo es *qué falta*), correo |
| `DocumentoEmitido` | M4 | tramite_id, codigo, sha256 | M2, M3 |
| `DocumentoRevocado` | M4 | codigo, motivo | M3 |

## Endpoints JSON (para el front; se implementan en cada sprint)
| Método | Ruta | Módulo | Uso |
|---|---|---|---|
| GET | `/validacion/tramites?estado=&eje=` | M2 | bandeja paginada |
| POST | `/validacion/tramites/{uuid}/evaluar` | M2 | ejecutar reglas sin recargar |
| POST | `/validacion/tramites/{uuid}/aprobar` | M2 | — |
| POST | `/validacion/tramites/{uuid}/rechazar` | M2 | `{motivo}` |
| POST | `/validacion/tramites/{uuid}/pedir-informacion` | M2 | `{motivo}` (qué falta) |
| POST | `/documentos/{documento}/verificar` | M4 | `{metodo, resultado, detalle}` |
| POST | `/documentos/tramites/{uuid}/emitir` | M4 | `{tipo}` |
| GET | `/verificar/{codigo}` | M4 | público |
| POST | `/verificar/archivo` | M4 | público, sube PDF |
| GET | `/indicadores/api/{clave}?desde=&hasta=` | M4 | datos para gráficas |

Los trámites se exponen por `uuid` (no por id ni folio) en URLs. El JS usa `resources/js/lib/http.js` (CSRF y errores 401/403/419/422/429/500 normalizados). Formato de error: el de Laravel, `{ "message": "...", "errors": { campo: [..] } }`.
