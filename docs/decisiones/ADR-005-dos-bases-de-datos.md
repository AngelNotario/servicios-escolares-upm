# ADR-005 · Base de datos institucional del alumno + base propia del sistema

- **Estado:** Aceptada (forma de trabajo) · la conexión definitiva está por confirmar con DII (P19, P20)
- **Fecha:** 2026-10-22
- **Decide:** residentes · registra Ángel Eduardo Notario Posadas

## Contexto
En la UPM, los datos de los alumnos viven en **una sola base institucional** que comparten todos los sistemas. Cada sistema recibe **una base aparte** para lo suyo. Lo más probable es que este sistema use dos bases, pero aún no es seguro. La indicación es **trabajar como una sola por ahora**.

## Decisión
1. Hoy hay **una sola base PostgreSQL** (local `se_local`), pero el código se escribe como si fueran dos:
   - **Datos del alumno** (identidad, carrera, situación, calificaciones si viven allá): solo se leen o escriben a través de **contratos** en `app/Core/Contracts` (por ejemplo `PadronAlumnosContract`). Ningún módulo hace `JOIN` contra tablas institucionales.
   - **Datos del sistema** (trámites, historial, documentos, bitácoras, alertas): tablas propias en la conexión `pgsql`.
2. La relación entre ambas se hace por un **identificador estable del alumno** (matrícula o el id que defina DII), nunca por llaves foráneas entre bases.
3. Los datos institucionales que hoy simulamos van en el **esquema `institucional`** de la misma base local, con su propia conexión `institucional` en Laravel. Pasar a dos bases es solo cambiar variables de entorno: `INSTITUCIONAL_DB_*`.
4. Cada contrato tiene dos implementaciones: **base de datos** y **ficticia**. Las pruebas usan la ficticia; el entorno local puede usar cualquiera.
5. Si un reporte necesita cruzar datos (métricas, 911), se copia lo necesario a tablas propias (**instantánea por periodo**) en vez de consultar en vivo entre bases.

## Alternativas consideradas
- **Escribir directo sobre la base institucional**: acopla el sistema a un esquema ajeno que no controlamos y pone en riesgo a los demás sistemas.
- **Replicar toda la base del alumno**: duplica datos personales y obliga a sincronizar todo.
- **`postgres_fdw` / vistas entre bases**: posible si DII lo permite, pero depende de que ambas sean PostgreSQL y del permiso de DII; queda como optimización futura.

## Consecuencias
- Un poco más de código (repositorios y contratos), a cambio de no reescribir módulos cuando se separen las bases.
- Las pruebas no dependen de la base institucional.
- Pendiente con DII:
  - motor y versión de la base institucional;
  - si el sistema solo lee o también escribe (por ejemplo las calificaciones de docentes);
  - nombre del identificador del alumno.
