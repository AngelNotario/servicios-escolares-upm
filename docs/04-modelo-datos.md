# 04 · Modelo de datos (S1-05)

**Estado:** Core **implementado** en migraciones (S2-05). Tablas de M2/M4 en diseño (se crean en sus sprints). Pendiente P2, P9, P14.

Una sola base PostgreSQL; tablas agrupadas por módulo (prefijo en el nombre de la migración: `core_`, `m2_`, `m4_`). Nombres en español, `snake_case`, plural. PK `bigint`; `uuid` donde se expone públicamente. Fechas `timestamptz` (UTC en BD, se muestran en hora de Ciudad de México).

```mermaid
erDiagram
    users ||--o{ tramites : "solicita"
    users ||--o{ tramite_historial : "actúa"
    tipos_tramite ||--o{ tramites : clasifica
    tramites ||--o{ tramite_historial : registra
    tipos_tramite ||--o{ requisitos_tramite : "tiene (M1)"
    tramites ||--o{ documentos_tramite : "adjunta (M4)"
    tipos_documento ||--o{ documentos_tramite : tipifica
    documentos_tramite ||--o{ verificaciones_documento : "verifica (M4)"
    tramites ||--o{ validaciones_academicas : "evalúa (M2)"
    reglas_validacion ||--o{ validaciones_academicas : aplica
    tramites ||--o{ documentos_emitidos : "genera (M4)"
```

## Core — implementado (`database/migrations/2026_10_09_*_core_*`)
| Tabla | Columnas | Restricciones |
|---|---|---|
| `users` | id, name, email, password, … (Laravel) + columnas 2FA de Fortify | email único |
| `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `model_has_permissions` | spatie/laravel-permission | |
| `tipos_tramite` | id, clave, nombre, eje, activo, dias_atencion, timestamps | clave única; `CHECK eje IN (ingreso, reinscripcion, calificaciones)` |
| `tramites` | id, uuid, folio, tipo_tramite_id, solicitante_id, estado, periodo, datos `jsonb`, timestamps | uuid y folio únicos; FK con `RESTRICT`; `CHECK estado IN` los **7 estados** (doc 05); índices `(estado, tipo_tramite_id)` y `(created_at)` |
| `tramite_historial` | id, tramite_id, estado_anterior, estado_nuevo, usuario_id, motivo, created_at | FK con `RESTRICT`; `CHECK` de ambos estados contra los 7; índice `(tramite_id, created_at)`; solo inserción. `motivo` guarda también *qué falta* al pedir información |
| `folio_consecutivos` | anio (PK), ultimo | |

Notas:
- Estados: la migración `…000200` creó la versión de 5; `…000500` la lleva a los 7 acordados y renombra `listo` → `listo_para_entrega` (doc 05). Las migraciones llevan los valores escritos, no leídos del enum, para que no cambien de significado.
- `RESTRICT` en las FK: un trámite o usuario con historial no se puede borrar (auditoría).
- `tramites.datos` (`jsonb`) guarda la captura específica de cada tipo de trámite mientras el SRG-14 no defina columnas fijas (P2). Cuando se conozca, lo estable pasa a columnas.
- El modelo `User` se queda en `App\Models\User` (convención de Laravel/Fortify); los modelos de dominio viven en `App\Core\Models`.

## M2 · Validación académica — diseño (Sprint 3)
| Tabla | Columnas |
|---|---|
| `reglas_validacion` | id, clave (= clase PHP), nombre, eje, obligatoria, activa, parametros `jsonb` (p. ej. tolerancia en días) |
| `validaciones_academicas` | id, tramite_id, regla_id, cumple, motivo, evaluado_por (null = automática), created_at |

## M4 · Documentos — diseño (Sprints 4–5)
| Tabla | Columnas |
|---|---|
| `tipos_documento` | id, clave (CURP, ACTA, CERT_BACH, …), nombre, verificacion_sugerida |
| `documentos_tramite` | id, tramite_id, tipo_documento_id, ruta, mime, tamano, sha256, estado (`pendiente`/`valido`/`rechazado`), subido_por |
| `verificaciones_documento` | id, documento_tramite_id, metodo (`curp`/`codigo_barras`/`manual`/`renapo`), resultado, detalle `jsonb`, verificado_por, created_at |
| `documentos_emitidos` | id, tramite_id, tipo, codigo_verificacion (uuid, único), ruta, sha256 (índice), emitido_por, emitido_at, revocado_at, motivo_revocacion |

## M4 · Indicadores
Vistas `vw_ind_*` sobre las tablas anteriores (doc 10). Sin tablas de captura.

## Padrón institucional (externo, solo lectura)
Conexión `padron` (`config/padron.php`), consumida solo por `PadronAlumnosContract`. Estructura **pendiente (P9)**; ver infra/S2-06.

## Pendiente de levantamiento
- P2: datos exactos del aspirante y del alumno (SRG-14).
- P14: formato del periodo (`tramites.periodo`, hoy `varchar(10)` libre).
- Si un trámite puede tener varios documentos emitidos (re-emisión).
