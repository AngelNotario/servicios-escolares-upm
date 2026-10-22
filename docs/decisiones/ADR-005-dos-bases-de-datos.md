# ADR-005 · Una sola base de datos para todo el sistema

- **Estado:** Aceptada (22/10/2026). Reemplaza la propuesta de dos bases del mismo día.
- **Decide:** Ángel Eduardo Notario Posadas, con indicación del área
- **Archivo:** se conserva el nombre `ADR-005-dos-bases-de-datos.md` para no romper referencias.

## Contexto
En la UPM existe una base institucional con los datos de los alumnos, y cada sistema recibe una base aparte. Se evaluó conectarse a ambas.

La indicación final del 22/10/2026 es **trabajar con una sola base**: en ella viven los datos del alumno, las calificaciones y todo lo propio del sistema. Además, el sistema **escribe** (no solo lee) y las calificaciones **viven en el sistema** (P20, P24).

## Decisión
1. **Una base PostgreSQL** (16+; local 18) con todas las tablas:
   - personas, aspirantes y alumnos;
   - catálogos académicos y calificaciones;
   - trámites, documentos, alertas, métricas y bitácoras.

   El modelo completo está en el doc 04.
2. Como no se conoce el motor de la base institucional (P19), **se supone PostgreSQL**. Si alguna vez hay que intercambiar datos con ella, se hará por exportación/importación o por contrato, no por consultas cruzadas.
3. **Se conserva una sola puerta para los datos del alumno**, el contrato `PadronAlumnosContract`. Hoy lo implementa `PadronAlumnosBaseDatos` sobre la misma base. Si en el futuro los datos del alumno se separan, basta con `PADRON_CONEXION_SEPARADA=true` y las variables `PADRON_DB_*`; no hay que reescribir módulos.
4. **La integridad la cuida también la base de datos:**
   - restricciones `CHECK` en los valores permitidos;
   - llaves foráneas con `RESTRICT`;
   - índices únicos parciales, por ejemplo un solo caso académico abierto por tipo y alumno.

   Los valores permitidos se escriben en cada migración y no se leen del código.
5. **Bitácoras particionadas por mes** (doc 14) para que crezcan sin degradar la VM (ADR-006).

## Alternativas consideradas
- **Dos bases (institucional + propia):** era la propuesta inicial; se descartó por indicación del área. El contrato del alumno deja abierta esa posibilidad.
- **Una base por módulo:** complica las transacciones (folio + trámite + historial) y los reportes.

## Consecuencias
- Transacciones reales entre módulos y reportes y métricas con consultas directas.
- Los datos personales y académicos son responsabilidad de este sistema: la trazabilidad (doc 14), los respaldos y los mínimos privilegios (S2-03) son obligatorios.
- `PADRON_DRIVER=db` en local y producción; `fake` solo en pruebas.
