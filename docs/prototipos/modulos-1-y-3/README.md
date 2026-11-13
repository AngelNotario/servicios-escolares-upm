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
