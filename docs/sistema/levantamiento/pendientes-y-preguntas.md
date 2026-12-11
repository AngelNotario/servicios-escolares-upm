# Pendientes y preguntas abiertas

Cada pregunta se cierra con fecha, respuesta y quién respondió; luego se actualiza el doc afectado y se busca su `TODO(levantamiento P#)` en el código.

| # | Pregunta | Doc | Bloquea | Estado | Respuesta |
|---|---|---|---|---|---|
| P1 | Agendar entrevistas con Servicios Escolares | levantamiento | S1-01, S1-07, S1-09 | Abierta | |
| P2 | Copia del formato SRG-14 actual | 04, 08 | S1-05 (datos del alumno), S1-07 | Abierta | Se recibió el **DSE-RG-14** (concentrado de calificaciones), no el SRG-14 de datos del alumno |
| P3 | ¿Hay acceso a un servicio de validación de CURP ante RENAPO para la UPM? | 09 | S1-11 | Abierta | Ver hallazgos en doc 09 §C |
| ~~P4~~ | ~~¿Aprueban folio verificable con código + QR + SHA-256?~~ | ADR-002 | Sprint 5 | **Cerrada 11/12/2026** | Sí (Servicios Escolares 11/12/2026). Implementado: constancia con folio, QR y SHA-256; verificación pública en `/verificar` (doc 16) |
| P5 | ¿Quién valida la lista de indicadores y sus fórmulas? | 10 | Sprint 6 | Abierta | |
| P6 | ¿Datos de prueba anonimizados de expedientes? | 04, 08 | Sprint 3 | Abierta | |
| ~~P7~~ | ~~¿Existe estado "requiere corrección" (devolver sin rechazar)?~~ | 05 | S1-03 | **Cerrada 2026-10-09** | Sí: *espera de información*. Acta de reunión: 7 estados (ADR-004) |
| P8 | Aprobación final: ¿control escolar o secretaría académica? ¿Separación por carrera? | 06 | S1-04 (cierre) | Abierta | Hoy ambos roles pueden validar |
| P9 | Estructura del padrón y cuenta de solo lectura por VPN | 04, 07, infra/S2-06 | S2-06 | Abierta | Ahora parte de P19/P20 (base institucional, ADR-005) |
| ~~P10~~ | ~~Criterio exacto de promovido / no promovido~~ | 08, 13 | S1-09 | **Cerrada 11/12/2026** | No promovido cuando **adeuda 4 asignaturas acumuladas**; opciones: baja o repetir cuatrimestre (Servicios Escolares 11/12/2026) |
| ~~P11~~ | ~~Tolerancia de entrega del certificado de bachillerato~~ | 08 | S1-07 | **Cerrada 11/12/2026** | **6 meses** desde la fecha de ingreso (inscripción condicionada; normas 9ª, 13ª y 14ª). Parámetro `plazo_certificado_meses` |
| P12 | Normativa aplicable a verificación documental ("desde 2018") | 09 | S1-08 | Abierta | |
| P13 | ¿Más de 9 999 trámites al año? (folio de 5 dígitos) | 05 | — | Abierta | El código ya lo soporta |
| ~~P14~~ | ~~Formato del periodo / cuatrimestre (p. ej. `2026-3`)~~ | 04 | Sprint 3 | **Cerrada 11/12/2026** | Formato **AA-N** (`26-3` = sep–dic 2026), tomado del formulario real de reinscripción «4° TSU ESCOLARIZADO 26-3» |
| P15 | Colores e identidad institucional para la interfaz | 02 | — | Abierta | Hoy azul provisional |
| P16 | Infraestructura: ¿repo en organización de DII? | infra | S2-04 | Abierta | La parte de la VM pasa a P21/P22 |
| ~~P17~~ | ~~Cancelado: ¿quién puede cancelar (personal / alumno)? ¿desde qué estados? ¿se pide motivo?~~ | 05, 06 | S1-03 (cierre) | **Cerrada 11/12/2026** | **Se pide motivo** para cancelar cualquier trámite (Servicios Escolares 11/12/2026). Cancela Servicios Escolares |
| ~~P18~~ | ~~Espera de información: ¿plazo para completar? ¿qué pasa si el alumno no responde?~~ | 05, 10 | Sprint 3 | **Cerrada 11/12/2026** | **De 1 a 3 días hábiles** según el trámite (Servicios Escolares 11/12/2026). Catálogo `tipos_tramite.dias_atencion`; vencidos se marcan en la bandeja. Qué pasa al vencer: sin regla (se atiende manualmente) |
| ~~P19~~ | ~~Base institucional: motor y versión~~ | ADR-005 | — | **Cerrada 22/10/2026** | Se trabaja con **una sola base** del sistema; motor no conocido, se supone PostgreSQL |
| ~~P20~~ | ~~¿El sistema solo lee o también escribe?~~ | ADR-005 | — | **Cerrada 22/10/2026** | El sistema **escribe** |
| P21 | Recursos de la VM | ADR-006, infra/requisitos-vm | Sprint 3 | **Propuesta enviada** | Los define el equipo: `infra/requisitos-vm.md` (2 vCPU, 4 GB, 40 + 50 GB); base dentro de la VM |
| P22 | ¿DII permite Docker en la VM? (si no, instalación nativa con script) | ADR-006 | Sprint 3 | Abierta | |
| P23 | Certificados falsos: ¿qué módulo externo los verifica, qué contrato expone, qué evidencia se guarda y qué pasa con el aspirante? | 09 | Sprint 4 | Abierta | Visita 22/10 |
| ~~P24~~ | ~~Calificaciones: escala, mínima aprobatoria, ¿parciales?~~ | 13 | Sprint 5 | **Cerrada 11/12/2026** | Escala **0 o de 7 a 10**, un decimal sin redondear; menos de 7 se registra 0; **sin parciales** (SE; normas 25ª) |
| P25 | Cambio de carrera en el ingreso: requisitos, plazos, cupo, quién autoriza | 08 | Sprint 4 | Abierta | |
| P26 | Modalidades: ¿qué cambia en lo administrativo en la mixta? Dual (una carrera): sedes, convenio, quién captura la calificación en sitio | 13 | Sprint 5 | Abierta | |
| ~~P27~~ | ~~Pre-registro y registro: datos y documentos de cada etapa; cuándo un aspirante pasa a alumno y recibe matrícula~~ | 04 | Sprint 4 | **Cerrada 11/12/2026** | El aspirante aceptado recibe matrícula **cuando cumple los requisitos de ingreso** (Servicios Escolares 11/12/2026); formato de la matrícula: P43 |
| P28 | Menores de edad: ¿qué documento sustituye al INE? ¿La edad se calcula al cierre del periodo de registro? | 08 | Sprint 4 | Abierta | Parcial 11/12/2026: para menores debe haber un **documento firmado por el tutor**; el formato lo entregará la UPM (tipo `CARTA_TUTOR`, se exige al asignar matrícula) |
| P29 | Formato 911 vigente y otros formatos que cambian por año: copia de cada uno y responsable | 10 | Sprint 3 (datos), 7 (reporte) | Abierta | |
| ~~P30~~ | ~~Reprobación acumulada ≥ 4: ¿qué resoluciones existen (repetir cuatrimestre, baja)? Valor de X días para iniciar la recuperación~~ | 13 | Sprint 6 | **Cerrada 11/12/2026** | Dos resoluciones: **baja** o **repetir el cuatrimestre** (Servicios Escolares 11/12/2026). X días de recuperación: sigue sin valor |
| P31 | Fecha límite de regularización (antes del fin del cuatrimestre) y reglas del extraordinario | 13 | Sprint 5–6 | Abierta | |
| P32 | Créditos: ¿mínimo o máximo por cuatrimestre? ¿Condicionan la reinscripción, el servicio social o las prácticas? | 13 | Sprint 5 | Abierta | |
| P33 | Alertas: ¿a quién y con cuánta anticipación? ¿Por correo? | 13 | Sprint 6 | Abierta | |
| ~~P34~~ | ~~Portal de docentes: ¿los docentes ya tienen cuenta institucional?~~ | 03 | Sprint 3 | **Cerrada 11/12/2026** | **Todos los docentes tienen correo institucional** (Servicios Escolares 11/12/2026) |
| P35 | Bitácoras: retención, quién las consulta, ¿hay sistema central de registros en DII? | 14 | Sprint 3 | Abierta | Provisional 07/12/2026: solo el administrador consulta la bitácora de cambios |
| ~~P36~~ | ~~Corrección de calificaciones después del cierre del acta: ¿quién autoriza?~~ | 13 | Sprint 5 | **Cerrada 11/12/2026** | La **solicita el docente** a Servicios Escolares, requiere **visto bueno de SAC** y la **ejecuta Servicios Escolares** (Servicios Escolares 11/12/2026) |
| ~~P37~~ | ~~Gratuidad: el sitio dice que la inscripción es «completamente gratis» y la convocatoria 2026 que «los primeros 100 no pagan». ¿Cuál aplica?~~ | 15 | — | **Cerrada 11/12/2026** | **La inscripción tiene costo** (Servicios Escolares 11/12/2026); se pide el recibo de caja validado |
| ~~P38~~ | ~~El portal institucional tiene un pre-registro en línea (`registro.html`). ¿Lo sustituye este sistema, conviven, o se importan sus datos?~~ | 15, P27 | Sprint 4 | **Cerrada 11/12/2026** | **No hay pre-registro en la página web** (Servicios Escolares 11/12/2026); el enlace quedó inactivo y la solicitud se hace en este sistema |
| ~~P39~~ | ~~Modalidades por programa (la convocatoria dice «Escolarizado / Mixto Dual»; reinscripción menciona semiescolarizada)~~ | 15, P26 | Sprint 4 | **Cerrada 11/12/2026** | Reporte de la Dirección General de Profesiones: los cinco programas son **escolarizados**; el concentrado DSE-RG-14 contempla escolarizado, mixto y dual |
| ~~P40~~ | ~~Claves oficiales de los programas educativos~~ | 04, 15 | — | **Cerrada 11/12/2026** | Claves DGP: ITIID 592303, IMRN 121386, IPET 512302, LGDT 615382, LCIA 621384 (y sus TSU) |
| P41 | El enlace «consulta de cédula» del sitio apunta a una URL de otra institución (universidadnaval) | 15 | — | Abierta | Cargado inactivo |
| ~~P42~~ | ~~La inscripción y la reinscripción se hacen en persona en la oficina de enlace. ¿Qué parte pasa a línea y con qué documentos (originales)?~~ | 15 | Sprint 4–5 | **Cerrada 11/12/2026** | La inscripción puede ser **en línea y presencial** (Servicios Escolares 11/12/2026). Implementado: captura en ventanilla |
| P43 | Formato oficial de la matrícula (hoy se captura a mano: 4 a 20 letras, números o guiones) | 16 | — | Abierta | |
| P44 | Formato de la carta del tutor para menores de edad | 16, P28 | — | Abierta | La UPM la proporcionará |
| P45 | Calendario de días inhábiles (vacaciones, festivos) para descontarlos de los plazos | 16 | — | Abierta | Hoy solo se saltan sábados y domingos |
| P46 | ¿Quién valida el trámite: también la Secretaría Académica, o solo Servicios Escolares? (P8) | 06 | — | Abierta | Hoy ambos roles validan; la bandeja es de Servicios Escolares |
| ~~P0~~ | ~~PHP local 8.2 vs Laravel 13~~ | 12 | S2-05 | **Cerrada 2026-10-09** | PHP 8.4.26 en `C:\php84` (ADR-003) |
