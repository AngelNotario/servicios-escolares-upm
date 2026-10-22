# 03 · Plan de desarrollo (v2 · 22/10/2026)

**Por qué hay versión 2:** la visita a la UPM del 22/10/2026 amplió el alcance con 15 puntos (`levantamiento/2026-10-22-visita-upm-requisitos.md`). Se agregan:
- dos bases de datos (ADR-005);
- despliegue en una VM limitada (ADR-006);
- antifraude del certificado de bachillerato;
- calificaciones a fondo, con créditos, regularidad y alertas (doc 13);
- modalidades y cambio de carrera;
- regla de edad e INE;
- formatos 911 versionados;
- métricas desde el origen;
- portales por tipo de usuario;
- módulo de seguridad y trazabilidad (doc 14).

**Capacidad:** 480 h por residente ≈ 16 semanas a ~30 h/sem, en 8 sprints de 2 semanas. Las fechas son aproximadas; ajustarlas al calendario de la residencia y al receso de diciembre.
**Leyenda:** `[x]` hecho y verificado · `[~]` implementado o propuesto, **falta validar** · `[ ]` pendiente.
**Responsables:** **Á** = Ángel (M2 y M4) · **J** = José Alberto (M1 y M3) · **T** = transversal, se acuerda en equipo · **?** = por asignar con DII (hay más residentes en el programa).

## Alcance: qué entra en la residencia y qué queda para después

El alcance creció más de lo que caben 480 h por persona. Para no prometer de más:

| Va en la residencia (MVP) | Queda en la fase 2 o con otros residentes |
|---|---|
| Base de pre-registro y registro (punto 7) | Portal docente completo (horarios, listas, asistencia) |
| Seguridad y trazabilidad (15) | Sedes externas del modelo dual con convenios y evaluación en sitio (6), salvo lo mínimo |
| Reglas de ingreso: certificado, edad/INE, cambio de carrera (3, 5, 9) | Integración en vivo con RENAPO (sin API pública) |
| Calificaciones: actas, extraordinario, créditos, regularidad, alertas (4, 11, 12, 13) | Todos los formatos oficiales además del 911 |
| Formato 911 versionado + catálogo de métricas y tablero (8, 10) | |
| Documentos emitidos verificables (SHA-256) | |
| Despliegue reproducible en VM limitada (2) | |

**Por confirmar con DII:**
- quién desarrolla el portal docente (P34);
- si las calificaciones viven en la base institucional o en la del sistema (P24).

Esas dos respuestas pueden mover tareas entre columnas.

---

## Sprint 1 · Levantamiento y diseño (sem 1–2) — cerrando
- [ ] S1-10 Entrevista con Servicios Escolares + SRG-14 *(entrevista 13/10 y visita 22/10 registradas; falta la minuta del 13/10 y la copia del SRG-14)*
- [ ] S1-01 Catálogo de trámites del MVP *(agregar cambio de carrera y trámite de identificación para menores)*
- [x] S1-02 Folio SE-AAAA-XXXX
- [~] S1-03 Máquina de 7 estados (ADR-004) *(faltan P17 y P18)*
- [~] S1-04 Roles y permisos *(se amplían a docente y a portales en el Sprint 3)*
- [~] S1-05 Modelo de datos *(se amplía: catálogos académicos y calificaciones, doc 13; dos bases, ADR-005)*
- [~] S1-06 Contrato entre módulos *(agregar contratos institucionales y de calificaciones)*
- [ ] S1-07 Reglas de ingreso *(+ antifraude del certificado, edad/INE, cambio de carrera)*
- [~] S1-08 Verificación documental *(+ certificados falsos, punto 3)*
- [ ] S1-09 Reinscripción y calificaciones *(sustituido y ampliado por el doc 13)*
- [x] S1-11 CURP / RENAPO
- [x] Registro de la visita del 22/10 y ADR-005, ADR-006

## Sprint 2 · Base técnica (sem 3–4) — adelantado
- [x] S2-05 Esqueleto Laravel 13, login, roles, núcleo de trámites (100 pruebas)
- [x] Repositorio en GitHub con `main` y `develop`
- [~] S2-04 CI *(listo; falta confirmar la primera ejecución)*
- [~] S2-01/02/03 Infraestructura *(S2-01 cambia de CT a VM por ADR-006; S2-03 vigente si DII da la base)*
- [~] S2-06 Padrón solo lectura → **se convierte en la conexión institucional (ADR-005)**

## Sprint 3 · Fundaciones ampliadas (sem 5–6)
| Tarea | Resp. | Puntos |
|---|---|---|
| **Módulo de seguridad:** bitácoras de autenticación, accesos y cambios, con IP; particionado mensual; pantalla de consulta (doc 14) | Á | 15 |
| **Portales:** `/alumno`, `/escolares`, `/docentes`, `/admin`, cada uno con su layout, menú y permisos; rol `docente` | T | 14 |
| **Capa institucional (ADR-005):** conexión y esquema `institucional`, contratos de alumno, carrera y situación; implementación ficticia | Á | 1 |
| **Catálogos académicos:** carreras, modalidades, planes, materias con créditos, periodos con fechas límite, parámetros académicos versionados | T | 6, 12 |
| **Diccionario de datos y catálogo de métricas:** qué se captura, para qué indicador y para qué campo del 911 | Á | 8, 10 |
| **Despliegue en VM:** Docker Compose de bajo consumo, scripts de respaldo y restauración, medición de consumo (ADR-006) | Á | 2 |

Entregable: base sobre la que se construye todo lo demás, con trazabilidad activa desde el primer registro.

## Sprint 4 · Pre-registro, registro e ingreso (sem 7–8)
| Tarea | Resp. | Puntos |
|---|---|---|
| Pre-registro del aspirante y paso a registro/inscripción: datos, documentos por convocatoria, captura de variables del 911 | J (portal) + Á (reglas) | 7, 8 |
| **Antifraude del certificado de bachillerato:** folio y QR del certificado, verificación con evidencia, registro de casos sospechosos, candado de inscripción, alerta; contrato para el módulo externo con el que se integrará | Á | 3 |
| **Regla de edad e INE:** edad calculada al cierre del periodo de registro (si cumple 18 dentro del periodo se trata como mayor de edad); requisito alterno para menores | Á | 9 |
| **Cambio de carrera durante el ingreso:** trámite y reglas | J (solicitud) + Á (reglas) | 5 |
| Bandeja de validación de M2 (antes en el Sprint 3) con aprobar / pedir información / rechazar | Á | — |

## Sprint 5 · Calificaciones y créditos (sem 9–10)
| Tarea | Resp. | Puntos |
|---|---|---|
| Inscripción a materias (carga) por periodo, modalidad y grupo | T | 6 |
| **Actas de calificación:** captura por el docente en su ventana, borrador, cierre y corrección autorizada con bitácora | ? / Á (reglas) | 4, 14 |
| Ciclo de la calificación: acreditada, no acreditada, regularizada, extraordinario, reprobada definitiva y recursamiento | Á | 4, 11 |
| Créditos y avance del alumno | Á | 12 |
| Historial académico del alumno (portal del alumno, solo lectura) | J | 14 |

## Sprint 6 · Reinscripción, regularidad y alertas (sem 11–12)
| Tarea | Resp. | Puntos |
|---|---|---|
| Situación académica: regular, irregular, en riesgo, reprobación acumulada ≥ 4 | Á | 11 |
| Plazos parametrizables: regularización antes del fin del cuatrimestre, paso a extraordinario, inicio de la recuperación en X días | Á | 11 |
| Casos de reprobación acumulada: disparo automático, resolución manual (repetir cuatrimestre bajo condiciones) | Á | 11 |
| **Motor de alertas:** tarea programada diaria; inscripción o reinscripción incompleta, actas sin cerrar, plazos por vencer, riesgo | Á (detección) + J (aviso al alumno) | 13 |
| Reinscripción con candados según la situación académica | Á | 11 |

## Sprint 7 · Documentos, formatos y métricas (sem 13–14)
| Tarea | Resp. | Puntos |
|---|---|---|
| Emisión de documentos con código, QR y SHA-256, más verificación pública (ADR-002) | Á | — |
| **Formatos versionados por año:** motor de definiciones (campos → consultas) y **formato 911** del ciclo vigente, con exportación a Excel | Á | 10 |
| **Tablero de métricas:** ingreso, regularidad, aprobación, alertas, tiempos de trámite y antifraude, desde tablas de resumen precalculadas | Á | 8 |

## Sprint 8 · Integración, despliegue y cierre (sem 15–16)
- [ ] Integración de punta a punta con los módulos de José Alberto y con el módulo externo de certificados
- [ ] Pruebas con usuarios del área; medición de tiempos contra la línea base
- [ ] Despliegue en la VM de Proxmox; respaldo y restauración probados en otra VM
- [ ] Revisión de seguridad (permisos por portal, bitácoras, archivos privados, límites de solicitudes)
- [ ] Manuales de usuario por portal, manual técnico e informe de residencia

## Riesgos
| Riesgo | Mitigación |
|---|---|
| **Alcance mayor que las horas disponibles** | Tabla de MVP y fase 2; acordarla con el asesor y DII esta semana |
| Base institucional desconocida (motor, esquema, permisos) | Contratos e implementación ficticia (ADR-005); el código no depende de ella |
| VM con muy pocos recursos | Presupuesto de memoria por servicio, sin servicios extra, medición en el Sprint 3 (ADR-006) |
| Reglas de calificaciones sin confirmar | Todo es parámetro por periodo; reglas como clases con pruebas que documentan el supuesto |
| Formatos 911 que cambian cada año | Definiciones versionadas; no se programa el formato fijo en el código |
| Bitácoras que crecen sin control | Particionado mensual y retención configurable |
| Integración con el módulo externo de certificados | Contrato definido desde el Sprint 4, con implementación ficticia |
| Choques entre residentes | Monolito modular, PR pequeños, `app/Core` revisado por ambos |
