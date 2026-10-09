# S2-06 · Cuenta de solo lectura hacia el padrón de alumnos (entorno de pruebas)

**Estado:** código listo con padrón ficticio; **bloqueado** por acceso (VPN + cuenta + estructura). Pregunta P9.

## Lo que ya está en el código
- `App\Core\Contracts\PadronAlumnosContract` — lo único que usan los módulos: `alumnoPorMatricula`, `calificaciones`, `estatusAcademico`.
- `FakePadronAlumnos` — datos ficticios (`DEMO0001` promovido, `DEMO0002` no promovido). Activo con `PADRON_DRIVER=fake` (por defecto y en pruebas).
- `PadronAlumnosBaseDatos` — usa la conexión `padron` (`config/padron.php`). Sus métodos fallan con un mensaje claro hasta conocer las tablas: no se inventan consultas.
- `php artisan padron:probar` — conecta y **verifica que la cuenta no pueda escribir** (intenta crear una tabla dentro de una transacción que siempre se revierte).

## Solicitud a DII (copiar y enviar)
> **Asunto:** Acceso de solo lectura al padrón de alumnos (entorno de pruebas) — Sistema de Servicios Escolares
>
> Para la residencia del Sistema de Servicios Escolares (módulos de validación académica y reinscripción) solicitamos:
> 1. Acceso por VPN al entorno de **pruebas** del padrón de alumnos.
> 2. Una cuenta de base de datos **de solo lectura**, idealmente limitada a vistas con las columnas mínimas:
>    - alumno: matrícula, nombre completo, carrera, cuatrimestre actual, CURP;
>    - calificaciones: matrícula, periodo, clave y nombre de materia, calificación, tipo de evaluación, acreditada (sí/no);
>    - estatus por periodo, si existe (promovido / no promovido / baja).
> 3. Datos **anonimizados** o ficticios en ese entorno.
> 4. Diccionario de datos de esas vistas (tipos, significado de claves, formato del periodo).
>
> Motor y versión de la BD, host, puerto y nombre de la base. Las credenciales se guardarán solo en el `.env` local (no se versionan).
> Atentamente, Ángel Eduardo Notario Posadas (22270883) y José Alberto Hernández Silva (22270874).

## Al recibir el acceso
1. `.env`: `PADRON_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD/SCHEMA`; mantener `PADRON_DRIVER=fake`.
2. Conectar la VPN y correr `php artisan padron:probar` → debe decir *solo lectura confirmada*.
3. Documentar la estructura real en `docs/04-modelo-datos.md` (sección Padrón) y cerrar P9.
4. Implementar `PadronAlumnosBaseDatos` con pruebas; recién entonces `PADRON_DRIVER=db` en local.
