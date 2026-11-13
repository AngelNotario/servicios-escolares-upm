# 04 · Modelo de datos (S1-05)

**Estado:** **implementado completo** en migraciones (22/10/2026) sobre **una sola base PostgreSQL** (ADR-005): 42 tablas del dominio más las de Laravel y permisos. Probado con 166 pruebas (incluye 13 pruebas de restricciones en la base). Quedan detalles por confirmar con el área (P2, P14, P24, P26–P32), siempre como parámetros o catálogos, no como cambios de estructura.

Convenciones:
- nombres en español, `snake_case`, plural;
- PK `bigint`; `uuid` en lo que se expone por URL;
- fechas `timestamptz`;
- FK con `RESTRICT`: nada con historial se borra;
- valores permitidos con `CHECK` escritos en la migración;
- datos personales solo en `personas`.

## 1. Ingreso, alumnos y documentos

```mermaid
erDiagram
    personas ||--o| users : "cuenta"
    personas ||--o{ preregistros : "aspira"
    convocatorias ||--o{ preregistros : ""
    periodos ||--o{ convocatorias : ""
    preregistros ||--o| registros : "se registra"
    preregistros ||--o{ cambios_carrera : ""
    registros |o--o| alumnos : "genera"
    personas ||--o| alumnos : ""
    carreras ||--o{ alumnos : ""
    planes_estudio ||--o{ alumnos : ""
    modalidades ||--o{ alumnos : ""
    sedes_externas |o--o{ alumnos : "dual"
    alumnos ||--o{ reinscripciones : ""
    personas ||--o{ documentos : ""
    tipos_documento ||--o{ documentos : ""
    documentos ||--o{ verificaciones_documento : ""
    documentos ||--o| certificados_bachillerato : "antifraude"
    tramites ||--o{ documentos_emitidos : ""
```

## 2. Calificaciones, regularidad y alertas

```mermaid
erDiagram
    carreras ||--o{ planes_estudio : ""
    planes_estudio ||--o{ materias : "créditos"
    periodos ||--o{ grupos : ""
    materias ||--o{ grupos : ""
    users |o--o{ grupos : "docente"
    grupos ||--o{ inscripciones_materia : ""
    alumnos ||--o{ inscripciones_materia : "carga"
    grupos ||--o{ actas : ""
    actas ||--o{ calificaciones : ""
    inscripciones_materia ||--o{ calificaciones : ""
    calificaciones ||--o{ correcciones_calificacion : ""
    alumnos ||--o{ situacion_academica_historial : ""
    alumnos ||--o{ casos_academicos : "≥4 reprobadas"
    inscripciones_materia ||--o| recuperaciones : ""
    alumnos |o--o{ alertas : ""
```

## 3. Tablas por dominio

| Dominio | Tablas | Migración | Puntos de la visita |
|---|---|---|---|
| Núcleo de trámites | `tipos_tramite`, `tramites`, `tramite_historial`, `folio_consecutivos` | `2026_10_09_0001xx–0005xx` | — |
| Catálogos académicos | `modalidades`, `carreras`, `carrera_modalidad`, `planes_estudio`, `materias`, `sedes_externas` | `…100100` | 6, 12 |
| Periodos y parámetros | `periodos` (fechas límite), `parametros_academicos` (versionados, con `confirmado` y `fuente`) | `…100200` | 9, 11 |
| Personas | `personas` (+ variables del 911), `users.persona_id`, `users.activo` | `…100300` | 8, 10 |
| Pre-registro e ingreso | `tipos_documento`, `convocatorias`, `convocatoria_documentos` (por edad), `preregistros`, `cambios_carrera` | `…100400` | 5, 7, 9 |
| Alumnos y registro | `alumnos` (situación, créditos y reprobadas en caché), `registros` (candado del certificado, edad al corte), `reinscripciones` | `…100500` | 3, 7, 9 |
| Documentos | `documentos`, `verificaciones_documento`, `certificados_bachillerato`, `documentos_emitidos` | `…100600` | 3 |
| Calificaciones | `grupos`, `inscripciones_materia`, `actas`, `calificaciones` (con IP), `correcciones_calificacion` | `…100700` | 4, 14 |
| Regularidad | `situacion_academica_historial`, `casos_academicos`, `recuperaciones` | `…100800` | 11 |
| Alertas | `alertas` (con `clave_unica` para no duplicar) | `…100900` | 13 |
| Formatos y métricas | `formatos` (por ciclo y versión), `formato_generaciones`, `metricas_definiciones`, `metricas_valores` | `…101000` | 8, 10 |
| Seguridad | `bitacora_autenticacion`, `bitacora_accesos`, `bitacora_cambios` (particionadas por mes), función `crear_particion_mensual` | `…101100` | 15 |

## 4. Reglas que protege la base de datos
| Regla | Cómo |
|---|---|
| Estados válidos (trámite, preregistro, registro, acta, alerta, caso…) | `CHECK` por tabla |
| Un registro no queda «completo» sin alumno y con el candado del certificado puesto | `registros_completo_check` |
| Acta cerrada siempre con quién y cuándo | `actas_cierre_check` |
| Calificación en rango (provisional 0–100 mientras se confirma la escala, P24) | `CHECK` |
| Una corrección autorizada siempre tiene quién la autorizó | `correcciones_autorizacion_check` |
| Cambio de carrera a una carrera distinta | `cambios_carrera_distinta_check` |
| Un solo caso académico abierto por tipo, alumno y periodo | índice único parcial |
| Una sola versión vigente por formato y ciclo | índice único parcial |
| Un solo valor por parámetro, plan y periodo (incluido el global) | índice único `NULLS NOT DISTINCT` |
| Formato de CURP y de SHA-256 | expresiones regulares en `CHECK` |
| Caso manual siempre con quién lo abrió; cambio de situación manual con usuario | `CHECK` |

## 5. Datos iniciales
- **Todos los entornos** (`CatalogosBaseSeeder`):
  - modalidades (escolarizada, mixta, dual) y tipos de documento base;
  - 11 parámetros académicos: solo 2 confirmados (4 reprobadas acumuladas y edad de 18); el resto vacíos y sin confirmar;
  - 21 métricas definidas.
- **Solo local** (`DemoAcademicoSeeder`): 2 carreras demo (una dual), planes, materias con créditos, un periodo con fechas límite, una sede externa, 2 alumnos ficticios con calificaciones y un docente demo.

## 6. Pendiente de levantamiento
- P2 / P27: datos y documentos exactos del pre-registro y del registro.
- P14: formato de la clave del periodo.
- P24: escala y mínima aprobatoria (hoy rango provisional 0–100).
- P26: qué cambia en la modalidad mixta; quién califica en sitio en la dual.
- P29: catálogo de sexo y variables exactas del formato 911 vigente.
