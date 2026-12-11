# 15 · Diseño funcional provisional (basado en información pública)

- **Fecha:** 07/12/2026
- **Estado:** Vigente como propuesta, **sujeta a cambios estructurales y de diseño** (ADR-007). **Actualización 11/12/2026:** Servicios Escolares respondió P4, P10, P11, P14, P17, P18, P24, P27, P30, P34, P36–P40 y P42, y entregó normas y formatos; lo confirmado y lo construido está en el **doc 16**.
- **Responsable:** Ángel Eduardo Notario Posadas

## Por qué existe este documento
Servicios Escolares no ha entregado documentación de sus procesos más allá de la visita del 22/10/2026
(`levantamiento/2026-10-22-visita-upm-requisitos.md`). Para no detener el desarrollo, el diseño se **teorizó a partir del
sitio público de la UPM** (`upm.edu.mx` y sus subpáginas, consultado el 19/11/2026) y de este repositorio.
Todo lo que sale de esa fuente es **provisional**: se puede cambiar cuando el área confirme sus procesos, y el sistema
está construido para que la mayoría de esos cambios sean **datos editables, no código**.

## Principio: lo que cambia por ciclo es configuración
| Cambia… | Dónde vive | Quién lo edita |
|---|---|---|
| Oferta educativa (programas, salida TSU, URL oficial, disponibilidad) | `carreras` + `carrera_modalidad` | Administrador · `/admin/programas` |
| Modalidades | `modalidades` | `/admin/modalidades` |
| Periodos y fechas | `periodos` | `/admin/periodos` |
| Convocatorias (fechas, descripción, documentos solicitados) | `convocatorias` + `convocatoria_documentos` | `/admin/convocatorias` |
| Tipos de documento | `tipos_documento` | `/admin/tipos-documento` |
| Formatos descargables y enlaces oficiales (versión, vigencia) | `formatos_enlaces` | `/admin/formatos` |
| Umbrales y plazos académicos | `parametros_academicos` (doc 13) | `/admin/parametros` (solo valor, confirmado y fuente) |

Reglas de la administración (`app/Modules/Administracion`):
- Un único controlador genérico (`CatalogoController`) con definiciones declarativas en `Catalogos.php`; agregar un
  catálogo es agregar una definición, no una pantalla.
- Cada alta o cambio se guarda en una transacción y queda en la **bitácora de cambios** con el valor anterior y el nuevo
  (motivo «Administración de catálogos»). Lo que no cambió no se registra.
- **No se borra nada**: los catálogos tienen FK `RESTRICT` y se desactivan con su bandera (`activa`/`activo`).
- Validación en el servidor: clave única, URL solo `http(s)`, rango de fechas, valor del parámetro según su tipo.
  La base repite las reglas con `CHECK`.
- Solo el permiso `catalogos.administrar` (rol admin) entra. El panel muestra lo **pendiente de configurar**:
  programas sin modalidad (no aparecen en la solicitud) y parámetros sin valor (sus funciones siguen deshabilitadas).

## Datos iniciales tomados del sitio (migración `2026_12_07_110000_configuracion_y_oferta_publica`)
Se cargan con `insertOrIgnore`: no sobrescriben lo que el administrador ya editó y no corren en pruebas.

| Dato | Valor cargado | Pendiente |
|---|---|---|
| Programas | ITIID (Ing. en Tecnologías de la Información e Innovación Digital, TSU Desarrollo de Software Multiplataforma), IMRN (Ing. en Manejo de Recursos Naturales, TSU Protección y Conservación Ambiental), IPET (Ing. Petrolera, TSU Perforación y Servicios a Pozos), LGDT (Lic. en Gestión y Desarrollo Turístico, TSU Turismo), LCIA (Lic. en Comercio Internacional y Aduanas, TSU Clasificación Arancelaria y Despacho Aduanero) | Claves oficiales (P40); **modalidades por programa (P39)**: se cargan sin modalidad, por eso aún no aparecen en la solicitud |
| Tipos de documento | Certificado médico, certificación de bachillerato, constancia de terminación, certificado de discapacidad | Cuáles son obligatorios en cada convocatoria |
| Formatos | SAC-RG-07 (regularizar asignaturas), DSE-RG-02 V4 2026 (solicitud de servicio) | Copia vigente confirmada por el área |
| Enlaces | Página de Servicios Escolares, admisiones, pre-registro del portal (P38), tabulador 2026 (vigente 02/2026–01/2027), cédula profesional (gob.mx) | «Consulta de cédula» se cargó **inactiva**: su URL apunta a otra institución (P41) |
| Convocatoria 2026 | **No se cargó**: el sitio no publica la fecha de inicio de clases ni el periodo | La crea el administrador; gratuidad por confirmar (P37) |

## Qué se implementó (07/12/2026)
- **Configuración** (`/admin`): panel, listados con búsqueda, alta y edición de los siete catálogos, bitácora.
- **Oferta y convocatorias** (`/oferta`, pública): programas activos, convocatoria abierta (o la última activa) con sus
  documentos y botón para iniciar la solicitud, formatos y enlaces vigentes agrupados por categoría. Enlazada desde la portada
  y desde el menú del aspirante («Convocatorias») y del alumno («Formatos»).
- **Inicio por perfil** (`/inicio`): administrador → Configuración; docente → Mis grupos; alumno → Mi trayectoria o Mi solicitud;
  control escolar → **Bandeja de trabajo**; secretaría académica → **Validación académica** (conteos y trámites más antiguos).
- **Menú por permisos**, con submenús «Gestión escolar» y «Administración», usable en celular.
- **Panel del alumno**: con matrícula muestra su trayectoria (carrera, situación, créditos); sin matrícula, su solicitud.
- La solicitud de ingreso solo ofrece programas activos **con al menos una modalidad**.

Pruebas: `tests/Feature/Administracion/{CatalogosTest,OfertaYNavegacionTest}.php` (alta y edición con modalidades y bitácora,
validaciones, parámetros de solo edición, acceso solo del administrador, oferta pública con formatos vencidos/inactivos ocultos,
inicio y menú de cada perfil, bandeja con folios).

## Qué no se implementa hasta confirmar
- Reglas de negocio de la inscripción y reinscripción presencial en la oficina de enlace (P42): qué pasa en línea y qué no.
- Relación entre el pre-registro del portal institucional y el de este sistema (P38).
- Cobros y gratuidad (P37). El sistema no cobra; solo enlaza el tabulador.
- Acciones de la bandeja de validación (tomar, pedir información, aprobar, rechazar): Sprint 4, esperando P8, P10, P11.

## Cómo cambiar este diseño
1. Si el cambio es de **datos** (un programa, una fecha, un formato, un umbral): se hace en `/admin`, sin despliegue.
2. Si es de **estructura** (un campo nuevo, un catálogo nuevo): migración nueva + definición en `Catalogos.php` + prueba.
3. Si contradice este documento: se actualiza este documento, la pregunta `P#` correspondiente y, si es una decisión, un ADR.
