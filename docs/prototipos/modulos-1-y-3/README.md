# Prototipo de pantallas · Módulos 1 y 3

Autor: **José Alberto Hernández Silva** (residente, módulos 1 *Solicitudes* y 3 *Seguimiento*).

Prototipo **estático** (HTML, CSS y JavaScript en el navegador, sin servidor ni base de datos) de las
pantallas del lado del alumno y del aspirante. Se guarda aquí como referencia visual para pasarlas a
vistas Blade dentro de `src/` (portal `/alumno`), conectadas a los servicios del núcleo
(`TramiteEstadoService`, folio `SE-AAAA-XXXX`) y a las tablas de la base única.

| Pantalla | Archivo | Qué cubre |
|---|---|---|
| Solicitud de ingreso | `html/solicitud.html` | Datos personales, escuela de procedencia, carrera y modalidad |
| Validación de CURP | `html/curp.html` | Registro y validación inicial de la CURP (formato) con QR |
| Perfil de ingreso | `html/perfil.html` | Perfil institucional del aspirante con QR |
| Documentos | `html/documentos.html` | Carga y control de documentos |
| Credenciales | `html/credenciales.html` | Vigencia de credenciales a partir de la lista de inscritos |
| Accesos | `html/accesos.html` | Datos de ingreso y simulación de permisos por rol |
| Formatos firmables | `html/formatos.html` | Datos para generar formatos |

Para verlo: abrir cualquier archivo de `html/` en el navegador. Las validaciones están en `js/` y
viven solo en el navegador; al migrar a Laravel deben repetirse en el servidor (FormRequests).
La CURP de ejemplo que aparece es la de muestra pública de RENAPO, no un dato real.

## Estado de la migración a Laravel (13/11/2026)

| Pantalla del prototipo | En el sistema | Notas |
|---|---|---|
| Solicitud de ingreso | `/alumno/ingreso` | Crea persona, pre-registro y trámite con folio `SE-AAAA-XXXX`. Validación en el servidor (`SolicitudIngresoRequest`), incluida la CURP con dígito verificador y coherencia con fecha y sexo (`App\Rules\Curp`). Carreras y modalidades salen del catálogo; el periodo, de la convocatoria abierta |
| Validación de CURP | Dentro de la solicitud y de los documentos | El documento de CURP se sube en «Mis documentos» |
| Documentos (lado del aspirante) | `/alumno/documentos` | Disco privado, SHA-256, PDF/JPG/PNG hasta 5 MB, lista de documentos de la convocatoria |
| Documentos (lado del personal) | `/documentos` (módulo 4) | Validar u observar con motivo; cada revisión queda en `verificaciones_documento` |
| Formatos firmables | `/alumno/tramites/{uuid}/comprobante` | Comprobante imprimible del trámite |
| Perfil de ingreso y credencial | `/alumno/perfil` | La credencial solo aparece si la persona ya es alumno (tiene matrícula) |
| Seguimiento (nuevo, módulo 3) | `/alumno`, `/alumno/tramites` | Panel, lista, detalle con avance e historial, y respuesta cuando Servicios Escolares pide información |
| Accesos (simulación de permisos) | Roles y permisos reales | Ya lo cubren Fortify + spatie/laravel-permission |
| Vigencia de credenciales (CSV) | **Pendiente** | Requiere tabla de credenciales y reglas de vigencia que debe definir Servicios Escolares |
| QR de perfil y credencial | **Pendiente** | Se hará con los documentos verificables (ADR-002), en el servidor y sin CDN |
