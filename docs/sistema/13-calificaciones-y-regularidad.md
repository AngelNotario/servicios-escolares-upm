# 13 · Calificaciones, créditos y regularidad académica

**Estado:** diseño propuesto (22/10/2026), a partir de la visita a la UPM (puntos 4, 6, 11, 12 y 13). **Ningún umbral ni plazo está confirmado:** todos son parámetros por ciclo y plan, marcados con su pregunta (P#). No se programan como reglas definitivas hasta validarlos con Servicios Escolares.

## 1. Conceptos y catálogos

| Entidad | Para qué | Campos clave |
|---|---|---|
| `carreras` | Oferta educativa | clave, nombre, modalidades permitidas |
| `modalidades` | Escolarizada, mixta, dual | clave, nombre, ¿requiere sede externa? (dual) |
| `planes_estudio` | Versión del plan de una carrera | carrera, clave, vigencia, créditos totales, cuatrimestres |
| `materias` | Asignaturas del plan | plan, clave, nombre, cuatrimestre, **créditos**, horas, ¿se cursa en sitio? (dual) |
| `periodos` | Cuatrimestres | clave (formato por confirmar, P14), fechas de inicio y fin, **fechas límite** (captura, regularización, extraordinario, recuperación) |
| `grupos` / `oferta` | Materia ofertada en un periodo | periodo, materia, grupo, docente, modalidad, sede (aula o empresa) |
| `sedes_externas` | Dual: empresa o sitio donde se cursa | nombre, convenio, responsable en sitio |
| `parametros_academicos` | Umbrales y plazos **versionados por periodo y plan** | clave, valor, vigente desde/hasta |

**Implementado (22/10/2026):** todas estas tablas existen en la base única (ADR-005), igual que las calificaciones, que viven en el sistema (P24). Ver doc 04.

## Implementado (07/12/2026)

A partir del demo v4 del equipo (`integraciones/2026-12-07-avances-v3-v4.md`), ya con las reglas de este documento:

| Pieza | Dónde | Regla |
|---|---|---|
| Portal docente (`/academico`) | `app/Modules/Academico` | El docente ve sus grupos y captura calificaciones solo con el acta ordinaria **abierta** |
| Escala | `CalificacionService::validarValor` | **0 o de 7 a 10**, un decimal sin redondear; menos de 7 se registra 0; sin parciales (Servicios Escolares 11/12/2026; normas 25ª). Sin valor en los parámetros, la captura está deshabilitada |
| Estado de la materia | `CalificacionService` | ≥ mínima → acreditada; < mínima → no acreditada. No admite captura en baja, regularizada, extraordinario ni reprobada definitiva |
| Créditos (§3) | `SituacionAcademicaService` | Suma de créditos de materias acreditadas o regularizadas |
| Asignaturas que adeuda | `SituacionAcademicaService` | No acreditadas, en extraordinario o reprobadas. Con **4** el alumno no es promovido (P10, 11/12/2026) |
| Situación (§4) | `SituacionAcademicaService` | reprobación acumulada (≥ `max_reprobadas_acumuladas`) → en riesgo (≥ `umbral_riesgo_reprobadas`, si tiene valor) → irregular (materias pendientes) → regular. «Repite cuatrimestre» no se sobrescribe |
| Alertas (§5) | `SituacionAcademicaService` | Una alerta por alumno al llegar a reprobación acumulada (crítica) o al umbral de riesgo (aviso) |
| Trazabilidad (doc 14) | `BitacoraCambios` | Cada captura y cada cambio de situación queda en `bitacora_cambios` con usuario e IP |
| Historial del alumno (`/alumno/historial`) | `app/Modules/Seguimiento` | Solo lectura: materias por periodo, calificación, estado, créditos y avance del plan |
| Consulta del personal | `/academico` | Control escolar y secretaría académica: materias, calificaciones y reinscripciones (solo lectura) |

| Cierre de acta (11/12/2026) | `GestionAcademicaService`, `/academico/actas` | Servicios Escolares cierra cuando todo el grupo tiene calificación |
| Corrección después del cierre (P36) | `/academico/correcciones` | Docente solicita → Secretaría Académica autoriza o rechaza con motivo → Servicios Escolares aplica; recálculo y bitácora |
| No promovidos (P30) | `/academico/situacion` | Servicios Escolares registra **baja** o **repetir cuatrimestre**; cierra el caso académico y la alerta; historial de situación |

Pendiente: regularización, extraordinario y recursamiento (actas de esos tipos), motor de alertas por plazos
(tarea programada) y asistencia mínima de 70 % (parámetro registrado; la asistencia no se captura en el sistema).

## 2. Ciclo de una calificación

```mermaid
stateDiagram-v2
    [*] --> inscrita : carga del alumno en el periodo
    inscrita --> en_curso
    en_curso --> acreditada : calificación final ≥ mínima
    en_curso --> no_acreditada : calificación final < mínima
    no_acreditada --> regularizada : regulariza antes del límite del cuatrimestre
    no_acreditada --> extraordinario : pasa el límite de regularización
    extraordinario --> acreditada : aprueba el extraordinario
    extraordinario --> reprobada_definitiva : no aprueba / no presenta
    reprobada_definitiva --> recursamiento : se inscribe de nuevo (recuperación)
    recursamiento --> acreditada
    recursamiento --> reprobada_definitiva
```

**Actas de calificación (portal de docentes):**
1. El docente captura por grupo dentro de la ventana de captura del periodo.
2. Guarda borradores y **cierra el acta**. Ya cerrada no puede editarla.
3. Una corrección después del cierre la autoriza Servicios Escolares, con motivo y en bitácora (doc 14).
4. Cada calificación conserva quién la capturó, cuándo y desde qué IP.

Pendiente (P24, P36): escala, calificación mínima aprobatoria, si hay parciales, quién autoriza correcciones.

## 3. Créditos (punto 12)
- Cada materia tiene créditos. El **avance** del alumno es la suma de créditos de materias acreditadas sobre los créditos totales del plan.
- **Por confirmar (P32):** ¿hay mínimo o máximo de créditos por cuatrimestre (carga académica)? ¿Los créditos condicionan la reinscripción o el servicio social y las prácticas?

## 4. Situación académica y regularidad (punto 11)

El sistema calcula la **situación académica** del alumno después de cada cierre de acta y de cada fecha límite:

| Situación | Condición (parámetro) |
|---|---|
| Regular | Sin materias pendientes |
| Irregular | Tiene materias no acreditadas, en extraordinario o en recursamiento |
| En riesgo | Acumulado de reprobadas definitivas = `umbral_riesgo` (p. ej. 3) — *propuesta para alertar antes del límite* |
| **Reprobación definitiva acumulada** | Acumulado ≥ `max_reprobadas_acumuladas` (**4**, según la visita) |

**Proceso posterior a la reprobación definitiva (≥ 4 acumuladas)**
- Disparo **automático**: al cerrar actas o al vencer el plazo de extraordinario, si el acumulado llega al umbral se crea un **caso** para Servicios Escolares y se alerta al alumno.
- Resolución **manual** por Servicios Escolares, con motivo:
  - repetir cuatrimestre bajo condiciones;
  - otra resolución que defina el reglamento (P30).
- Se puede **abrir un caso manualmente** aunque no se cumpla la regla, por ejemplo por una excepción documentada.

**Plazos (parámetros por periodo)**
| Parámetro | Regla (según la visita) | Pregunta |
|---|---|---|
| `fecha_limite_regularizacion` | Regularizar **antes del final del cuatrimestre**; si no, la materia pasa a **extraordinario** | P31 |
| `dias_max_inicio_recuperacion` | Máximo **X** días después de reinscribirse para **iniciar el trámite de recuperación**. Si no se inicia, la materia cuenta como reprobada y puede llevar al alumno a 4 o más acumuladas | P30 |
| `max_reprobadas_acumuladas` | 4 | P30 |

Implementación prevista:
- **Reglas como clases** (igual que las de M2), con sus parámetros leídos de `parametros_academicos` según el periodo.
- **Tarea programada diaria** (`schedule:run`, un solo proceso, ADR-006) que evalúa plazos vencidos y genera casos y alertas. Es idempotente: correrla dos veces no duplica nada.
- Cada cambio de situación queda en un **historial de situación académica**, igual que el historial de trámites.

## 5. Alertas (punto 13)

| Alerta | Se dispara cuando | Destinatarios |
|---|---|---|
| Inscripción incompleta | Aspirante aceptado sin completar registro o documentos N días antes del cierre | Alumno, Servicios Escolares |
| Reinscripción incompleta | Alumno sin reinscripción terminada N días antes del cierre | Alumno, Servicios Escolares |
| Acta sin cerrar | Grupo con acta abierta al acercarse el límite de captura | Docente, Servicios Escolares |
| Regularización por vencer | Materia no acreditada a N días del límite | Alumno |
| Recuperación por vencer | Plazo de inicio de recuperación por vencer | Alumno |
| Riesgo / reprobación acumulada | Llega a `umbral_riesgo` o a `max_reprobadas_acumuladas` | Alumno, Servicios Escolares (tutor, por confirmar) |
| Certificado sospechoso | La verificación del certificado de bachillerato no coincide (punto 3) | Servicios Escolares |

Modelo:
- Tabla `alertas`: tipo, alumno, referencia, severidad, estado (`abierta` / `atendida` / `descartada`), fechas y quién la atendió.
- Bandeja en el portal interno y aviso en el portal del alumno.
- Correo opcional, enviado por la cola en base de datos.
- Las alertas atendidas y descartadas cuentan para las métricas.

## 6. Modalidades y dual (punto 6)
- La modalidad se registra por **carrera/plan** (cuáles permite) y por **inscripción del alumno**.
- Dual (solo una carrera): las materias marcadas como "en sitio" se cursan en una **sede externa**, como una empresa o una aduana.
  - Por confirmar (P26): ¿quién captura esa calificación (docente o responsable en sitio)? ¿Se requiere convenio vigente para inscribir?
- Mixta: por confirmar qué cambia en lo administrativo (horarios, porcentaje en línea).

## 7. Métricas que nacen de esta área (punto 8)
- Aprobación y reprobación por materia, grupo, docente, carrera y modalidad.
- Alumnos regulares, irregulares y en riesgo por periodo.
- Extraordinarios presentados y aprobados.
- Recuperaciones iniciadas a tiempo frente a vencidas.
- Avance promedio en créditos por cohorte.
- Actas cerradas a tiempo.

Todas salen de las tablas de esta área y de los historiales, sin captura adicional (doc 10).
