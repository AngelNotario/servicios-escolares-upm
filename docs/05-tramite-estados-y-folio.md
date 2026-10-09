# 05 · Estados del trámite y folio (S1-02, S1-03)

**Estado:** propuesta del equipo **implementada y probada** en el Core (S2-05). Falta confirmar P7 y P13 con Servicios Escolares.

## Máquina de estados

```mermaid
stateDiagram-v2
    [*] --> recibido : M1 crea solicitud + folio
    recibido --> en_revision : M2 toma el trámite
    en_revision --> listo : M2 aprueba y M4 emite documento
    en_revision --> rechazado : M2 rechaza con motivo
    recibido --> rechazado : rechazo directo (p. ej. duplicado)
    listo --> entregado : se registra la entrega
    rechazado --> [*]
    entregado --> [*]
```

| De → A | Permiso requerido (doc 06) | Roles que lo tienen | Requiere |
|---|---|---|---|
| — → recibido | `tramites.crear` | alumno | — (requisitos de captura los define M1) |
| recibido → en_revision | `tramites.tomar_revision` | control escolar | — |
| en_revision → listo | `tramites.validar` | control escolar, secretaría académica | reglas obligatorias cumplen + documento emitido (lo verifican M2/M4 antes de llamar) |
| recibido / en_revision → rechazado | `tramites.validar` | control escolar, secretaría académica | **motivo obligatorio** (no vacío) |
| listo → entregado | `tramites.entregar` | control escolar | — |

Cualquier otra combinación (25 casos probados) lanza `TransicionInvalidaException`.

## Implementación (S2-05)
| Pieza | Archivo |
|---|---|
| Enum con transiciones, permiso por destino, etiqueta y color | `app/Core/Enums/EstadoTramite.php` |
| Única puerta de cambio: `iniciar()` y `cambiar()` | `app/Core/Services/TramiteEstadoService.php` |
| Evento (se dispara solo si la transacción se confirma) | `app/Core/Events/TramiteCambioEstado.php` |
| Historial de solo inserción | `app/Core/Models/TramiteHistorial.php` + tabla `tramite_historial` |

Garantías (cada una con prueba en `tests/Feature/Core/TramiteEstadoServiceTest.php`):
1. Transición + historial + evento en **una transacción**; si algo falla no queda nada a medias.
2. El trámite se relee con `SELECT … FOR UPDATE`: si dos personas actúan a la vez, la segunda ve el estado ya cambiado.
3. Asignar `$tramite->estado = …` y guardar fuera del servicio lanza `LogicException`; el folio no se puede modificar.
4. La BD rechaza estados fuera del catálogo (`CHECK`).
5. El modelo de historial no permite `update` ni `delete`; en producción, además, `se_app` no tiene esos privilegios (infra/S2-03).

**PENDIENTE (P7):** ¿existe "requiere corrección" (devolver al alumno sin rechazar)? Si sí, se agrega un caso al enum, sus transiciones y su prueba.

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
