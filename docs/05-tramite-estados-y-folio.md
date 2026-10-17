# 05 · Estados del trámite y folio (S1-02, S1-03)

**Estado:** **7 estados acordados en la reunión** (acta, lámina 11 del seminario), implementados y probados. Provisional hasta la entrevista S1-10: quién cancela y desde dónde (P17). Ver [ADR-004](decisiones/ADR-004-siete-estados.md).

> Corrección 2026-10-09: la primera versión tenía 5 estados y llamaba «listo» a «listo para entrega». Se agregaron **espera de información** y **cancelado**, y se renombró `listo` → `listo_para_entrega` (migración `2026_10_09_000500_core_tramites_siete_estados`).

## Máquina de estados

```mermaid
stateDiagram-v2
    [*] --> recibido : M1 crea solicitud y folio
    recibido --> en_revision : control escolar toma el trámite
    recibido --> rechazado : motivo obligatorio
    en_revision --> espera_informacion : pide dato (qué falta, obligatorio)
    espera_informacion --> en_revision : el alumno completa
    en_revision --> listo_para_entrega : se valida y M4 emite el documento
    en_revision --> rechazado : motivo obligatorio
    listo_para_entrega --> entregado : se registra la entrega
    recibido --> cancelado : provisional P17
    en_revision --> cancelado : provisional P17
    espera_informacion --> cancelado : provisional P17
    entregado --> [*]
    rechazado --> [*]
    cancelado --> [*]
```

| # | Estado (`valor`) | Significado | Final |
|---|---|---|---|
| 1 | Recibido (`recibido`) | M1 creó la solicitud y su folio | |
| 2 | En revisión (`en_revision`) | Control escolar valida | |
| 3 | Espera de información (`espera_informacion`) | Falta un dato o documento del alumno | |
| 4 | Listo para entrega (`listo_para_entrega`) | Documento emitido | |
| 5 | Entregado (`entregado`) | Se registró la entrega | ✔ |
| 6 | Rechazado (`rechazado`) | No procede; motivo obligatorio | ✔ |
| 7 | Cancelado (`cancelado`) | Se cancela el trámite | ✔ |

## Transiciones y permisos
El permiso depende del **par origen → destino**, no solo del destino: a *en revisión* se llega cuando control escolar toma el trámite **o** cuando el alumno completa la información.

| De → A | Permiso | Roles | Requiere |
|---|---|---|---|
| — → recibido | `tramites.crear` | alumno | — |
| recibido → en_revision | `tramites.tomar_revision` | control escolar | — |
| recibido → rechazado | `tramites.validar` | control escolar, secretaría académica | **motivo** |
| en_revision → espera_informacion | `tramites.pedir_informacion` | control escolar | **qué falta** (se guarda como motivo) |
| espera_informacion → en_revision | `tramites.completar_informacion` | alumno, **solo el solicitante** | — |
| en_revision → listo_para_entrega | `tramites.validar` | control escolar, secretaría académica | reglas obligatorias cumplen + documento emitido (M2/M4 lo verifican antes de llamar) |
| en_revision → rechazado | `tramites.validar` | control escolar, secretaría académica | **motivo** |
| listo_para_entrega → entregado | `tramites.entregar` | control escolar | — |
| recibido / en_revision / espera_informacion → cancelado | `tramites.cancelar` | control escolar | **provisional (P17)** |

Cualquier otra combinación (49 probadas) lanza `TransicionInvalidaException`.

**Supuestos provisionales (P17), aislados en `EstadoTramite::cancelacionProvisional()` y `Rol::permisos()`:**
- Se cancela solo antes de emitir el documento; desde *listo para entrega* no, porque requeriría revocar el documento (M4).
- Solo cancela control escolar; el alumno no puede cancelar su propio trámite.
- El motivo de cancelación es opcional.

Decisión de diseño (no regla de negocio): **pedir información exige decir qué falta**, porque el alumno lo necesita para completar y M3 se lo mostrará.

## Implementación
| Pieza | Archivo |
|---|---|
| Enum: 7 estados, transiciones con su permiso, etiqueta y color | `app/Core/Enums/EstadoTramite.php` |
| Única puerta de cambio: `iniciar()` y `cambiar()` | `app/Core/Services/TramiteEstadoService.php` |
| Evento (solo si la transacción se confirma) | `app/Core/Events/TramiteCambioEstado.php` |
| Historial de solo inserción | `app/Core/Models/TramiteHistorial.php` + tabla `tramite_historial` |
| Restricciones en BD | `CHECK` en `tramites.estado`, `tramite_historial.estado_nuevo` y `estado_anterior` |

Garantías (cada una con prueba en `tests/Feature/Core/TramiteEstadoServiceTest.php` y `tests/Unit/Core/EstadoTramiteTest.php`):
1. Transición + historial + evento en **una transacción**.
2. El trámite se relee con `SELECT … FOR UPDATE`; la transición y el permiso se validan contra el estado real bloqueado.
3. Solo el solicitante completa la información; el personal no puede hacerlo en su nombre; otro alumno tampoco.
4. Cambiar `estado` o `folio` fuera del servicio lanza `LogicException`.
5. La BD rechaza estados fuera del catálogo, incluido el nombre antiguo `listo`, en trámites y en historial.
6. El historial no permite `update`/`delete` (modelo) y en producción `se_app` no tiene esos privilegios (infra/S2-03).

Migración del cambio (probada en la BD local con un trámite real en `listo`): convierte `listo` → `listo_para_entrega` en `tramites` y en ambas columnas del historial; su reversa se **niega** si ya existen trámites en `espera_informacion` o `cancelado`, para no perder información.

**PENDIENTE (P18):** ¿*espera de información* tiene plazo? ¿Qué pasa si el alumno nunca completa (¿se cancela?, ¿quién?).

## Folio `SE-AAAA-XXXX`
- Formato: `SE-{año}-{consecutivo de 4 dígitos con ceros}` → `SE-2026-0001`. Reinicia cada año. `unique` en `tramites.folio`.
- **El año se toma en hora de Ciudad de México**, no en UTC: un trámite del 31 de diciembre a las 21:00 es del año que termina (probado).
- Generación (`app/Core/Services/FolioService.php`), dentro de la transacción que crea el trámite:
  ```sql
  INSERT INTO folio_consecutivos (anio, ultimo) VALUES (:anio, 0) ON CONFLICT (anio) DO NOTHING;
  UPDATE folio_consecutivos SET ultimo = ultimo + 1 WHERE anio = :anio RETURNING ultimo;
  ```
  El `UPDATE` bloquea la fila del año hasta el fin de la transacción → sin duplicados; si la creación del trámite se revierte, el número no se consume → sin huecos.
- Evidencia de concurrencia:
  - Prueba automática `FolioConcurrenciaTest`: con la fila tomada por una conexión, otra recibe `55P03 lock_not_available` y, al liberarse, obtiene el número siguiente.
  - Prueba de carga (2026-10-09, PostgreSQL 16): 20 clientes simultáneos × 25 folios = **500 folios, 500 únicos, del 1 al 500, 0 errores**.
- El folio identifica el **trámite**. El documento emitido lleva además **código de verificación + QR + SHA-256** (ADR-002).

**PENDIENTE (P13):** con más de 9 999 trámites en un año el consecutivo pasa a 5 dígitos (`SE-2026-10000`); el código y la validación ya lo aceptan. Confirmar que es aceptable.
