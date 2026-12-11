# 16 · Respuestas de Servicios Escolares y cierre del sistema (11/12/2026)

- **Fecha de la reunión:** 10–11/12/2026, en la UPM (Ángel Eduardo Notario Posadas)
- **Estado:** Implementado en `main` (commits del 11/12/2026)
- **Reemplaza:** las partes provisionales del doc 15 que estas respuestas confirman

## 1. Respuestas

| # | Pregunta (P#) | Respuesta de Servicios Escolares | Dónde quedó en el sistema |
|---|---|---|---|
| 1 | Escala de calificación (P24) | De 7 a 10; menos de 7 se registra como 0. No hay parciales. | Parámetros `escala_calificacion_maxima = 10`, `calificacion_minima_aprobatoria = 7`. `CalificacionService::validarValor` solo acepta 0 o de 7 a 10, con un decimal sin redondear (normas 25ª). |
| 2 | Promovido / no promovido (P10, P30) | No promovido cuando debe 4 asignaturas acumuladas; opciones: baja o repetir. | `SituacionAcademicaService` cuenta las asignaturas que adeuda (no acreditadas, en extraordinario o reprobadas). Pantalla **Alumnos no promovidos** (`/academico/situacion`): Servicios Escolares registra baja o repetición. |
| 3 | Corrección después del cierre del acta (P36) | La solicita el docente a Servicios Escolares, requiere visto bueno de SAC y la ejecuta Servicios Escolares. | `GestionAcademicaService`: solicitar (docente) → autorizar o rechazar con motivo (Secretaría Académica) → aplicar (Servicios Escolares). Pantalla `/academico/correcciones`. |
| 4 | Cancelación (P17) | Se pide motivo para cancelar cualquier trámite. | `EstadoTramite::requiereMotivo()` incluye *Cancelado*. |
| 5 | Plazos (P18) | De 1 a 3 días hábiles según el trámite. | `tipos_tramite.dias_atencion` (editable en Administración → Tipos de trámite). Cada etapa guarda `tramites.vence_el`; la bandeja ordena por plazo y filtra vencidos. |
| 6 | Matrícula (P27) | Un aspirante aceptado recibe su matrícula cuando cumple con los requisitos de ingreso. | `IngresoService::aceptar`: exige los documentos obligatorios de la convocatoria validados y un plan de estudios activo; crea el alumno. |
| 7 | Inscripción presencial (P42) | La inscripción puede ser en línea y presencial. | **Solicitud en ventanilla** (`/validacion/presencial`): mismo formulario; crea la cuenta del aspirante con contraseña temporal; `tramites.canal = presencial`. |
| 8 | Pre-registro web (P38) | No hay pre-registro en su página web. | El enlace a `registro.html` quedó inactivo. |
| 9 | Certificado de bachillerato (P11) | 6 meses para entregarlo a partir de la fecha de ingreso. | Inscripción condicionada: `alumnos.inscripcion_condicionada` y `certificado_limite` (parámetro `plazo_certificado_meses = 6`). El alumno ve el aviso en su panel. |
| 10 | Menores de edad (P28) | Debe haber un documento firmado por el tutor (formato pendiente). | Tipo de documento `CARTA_TUTOR`, exigido al asignar matrícula si el aspirante es menor al cierre del registro. Formato: P44. |
| 11 | Costo (P37) | La inscripción tiene costo. | Tipo de documento `RECIBO_CAJA` (recibo de caja validado). |
| 12 | Docentes (P34) | Todos los docentes tienen correo institucional. | Las cuentas docentes usan ese correo. |
| 13 | Folio + QR + SHA-256 (P4) | Sí. | Constancia de estudios emitida en PDF con código QR y huella SHA-256; verificación pública en `/verificar`. |

## 2. Documentos recibidos

| Documento | Qué se tomó |
|---|---|
| *Normas generales para el acceso, tránsito, permanencia y egreso en las universidades del Subsistema Tecnológico* (Consejo, sept. 2024) | Escala 0–10 con un decimal y mínima 7.0 (25ª); requisitos de ingreso y prórroga del certificado de 6 meses a 1 año (9ª, 13ª, 14ª); matrícula única ligada a la CURP (16ª); requisitos de reinscripción (21ª); ciclos de formación y créditos: 98.43 + 103.12 + 135.93 = 337.48 en 10 cuatrimestres (29ª); regularización sin costo (27ª). |
| Reporte de planes educativos de la Dirección General de Profesiones (institución 270095) | Claves oficiales de los cinco programas y de sus salidas TSU (`carreras.clave_dgp`, `clave_dgp_tsu`); todos registrados como escolarizados. |
| Concentrado DSE-RG-14 (Excel) | Escala alfabética (Preformal = NA, Receptivo 7, Básico 8, Autónomo 9, Estratégico 10); modalidades escolarizado, mixto y dual; asistencia mínima de 70 % para tener derecho a evaluación (parámetro `asistencia_minima_porcentaje`); calificación por unidades de aprendizaje. |
| Carpetas del formulario de reinscripción «4° TSU ESCOLARIZADO 26-3» | Formato del periodo **AA-N** (P14) y los documentos de reinscripción: recibo de caja validado, comprobante de salud, constancia de vigencia de derechos, kárdex, CURP, credencial, oficio de reingreso, oficio de SAC para reingreso y oficio de cambio de grupo o modalidad. |

Los documentos no se guardan en el repositorio (las reglas no admiten binarios); quedan con el residente.

## 3. Qué se construyó

**Bandeja de trámites** (`/validacion`, Servicios Escolares): lista con filtros por estado, tipo, texto y vencidos; detalle con datos, requisitos, documentos (validar u observar ahí mismo) e historial; acciones según permisos. La solicitud de ingreso se valida **asignando la matrícula**; la constancia, **emitiéndola**; la reinscripción, con sus documentos completos.

**Reinscripción** (`/alumno/reinscripcion`): el alumno la solicita en el periodo con reinscripción abierta y sube sus documentos; al validarla pasa al siguiente cuatrimestre (o conserva el suyo si repite). No procede si adeuda 4 asignaturas sin resolución.

**Constancia de estudios**: el alumno la pide desde su panel; Servicios Escolares la emite; el alumno descarga el PDF. Cualquiera la verifica con el QR, el código o el archivo. La Secretaría Académica puede revocarla (`/documentos/emitidos`).

**Calificaciones**: escala oficial en el portal docente; Servicios Escolares cierra actas (`/academico/actas`); corrección en tres pasos; resolución de no promovidos.

**Configuración**: catálogos nuevos *Planes de estudio* y *Tipos de trámite*; clave oficial DGP por programa; clave de periodo validada con el formato AA-N.

Permisos nuevos (doc 06): `actas.cerrar`, `calificaciones.solicitar_correccion`, `calificaciones.autorizar_correccion`, `calificaciones.aplicar_correccion`, `alumnos.resolver_situacion`, `tramites.capturar_presencial`.

## 4. Lo que sigue abierto

P43 formato de la matrícula · P44 formato de la carta del tutor · P45 días inhábiles del calendario · P46 si la Secretaría Académica también valida trámites · materias de cada plan (el DSE-RG-14 trae solo las de 1.º, 4.º y 7.º; se capturan en Administración cuando la UPM entregue los planes completos) · formato 911 (P29).
