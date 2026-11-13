# 09 · Módulo 4 · Documentos y verificación (S1-08, S1-11)

**Estado:** flujo diseñado (S1-08) e investigación inicial de RENAPO hecha (S1-11). Pendiente P3, P4, P12.

## Flujo de verificación de un documento recibido (S1-08)
```mermaid
flowchart TD
    A[Documento subido<br/>MIME, tamaño, SHA-256 al guardar] --> B{Tipo de documento}
    B -->|CURP| C[Validación local:<br/>formato + dígito verificador<br/>+ coincide con datos capturados]
    B -->|Trae código de barras / folio| D[Captura o lectura del código<br/>y comparación]
    B -->|Otro| E[Revisión manual con checklist]
    C --> F{¿Hay acceso a RENAPO?}
    F -->|Sí, P3| G[Consulta RENAPO]
    F -->|No| E
    D --> E
    G --> E
    E --> H{Decisión de la persona<br/>comentario obligatorio}
    H -->|válido| I[documentos_tramite.estado = valido]
    H -->|rechazado| J[estado = rechazado + motivo<br/>visible en M2 y M3]
```
Principio: **la verificación automática sugiere; la persona decide** y queda registrado quién, cuándo, con qué método y por qué (`verificaciones_documento`).

## A. Documentos recibidos (los que entrega el alumno/aspirante)
1. Carga (M1) → se guarda en `storage/app/private/tramites/{uuid}/`, se valida MIME (pdf/jpg/png) y tamaño, se calcula `sha256`.
2. Verificación (M4, rol `control_escolar`), un registro por intento en `verificaciones_documento`:
   | Método | Cómo | Estado |
   |---|---|---|
   | `curp` | Formato oficial (18 caracteres, regex) + dígito verificador; cadena legible coincide con datos capturados | Implementable ya |
   | `codigo_barras` | Leer/capturar el código de barras o folio del documento y compararlo | PENDIENTE: qué documentos lo traen |
   | `manual` | Revisión visual con checklist + comentario obligatorio | Implementable ya |
   | `renapo` | Consulta a servicio oficial | PENDIENTE S1-11 (acceso/convenio) |
3. Resultado: `valido` / `rechazado` (motivo) → visible en M2 y para el alumno en M3.

**Nota S1-08:** riesgo jurídico-normativo señalado en Notion ("desde 2018"). Documentar en levantamiento qué normativa aplica antes de automatizar la decisión; la verificación automática **sugiere**, la persona **decide**.

## B. Documentos emitidos (constancias, expedientes)
Ver [ADR-002](decisiones/ADR-002-folio-y-hash-sha256.md).
1. `EmisionDocumentoService::emitir()`:
   - genera `codigo_verificacion` (UUID) y URL `https://servicios-escolares.upm.edu.mx/verificar/{codigo}`;
   - renderiza la plantilla Blade → PDF (DomPDF) con folio del trámite, código, QR a la URL y código de barras del folio;
   - guarda el PDF en disco privado y calcula `hash_file('sha256', $ruta)` **del archivo final**;
   - registra en `documentos_emitidos` y dispara `DocumentoEmitido`.
2. Verificación pública `/verificar`:
   - **Por código/QR:** muestra tipo, titular (datos mínimos), fecha, estado (vigente/revocado) y hash registrado.
   - **Por archivo:** el usuario sube el PDF, se calcula su SHA-256 y se busca en `documentos_emitidos.sha256`. Coincide → íntegro; no coincide → alterado o no emitido por el sistema.
3. Revocación: `revocado_at` + motivo; la verificación lo muestra como revocado.

## C. CURP / RENAPO (S1-11) — investigación (2026-10-09)
Hallazgos:
- **No hay una API pública y abierta de RENAPO** para validar CURP desde sistemas de terceros. La consulta pública (gob.mx) es para personas y tiene captcha: no debe automatizarse.
- La validación automatizada existe **para dependencias de gobierno con cuenta/convenio**: por ejemplo, el Gobierno de Morelos opera un «WebService de validación de CURP ante RENAPO» con acceso por usuario y contraseña ([wscurp.morelos.gob.mx](https://wscurp.morelos.gob.mx/)). Es decir, el camino realista es a través de la **dependencia estatal o federal con la que la UPM ya tenga convenio**, no directo.
- Existen APIs comerciales de terceros que "validan CURP". **Se descartan**: implican enviar datos personales de aspirantes a un tercero sin contrato de encargado, lo que choca con la ley de protección de datos para sujetos obligados.
- Además de la CURP en sí, el documento que entregan los alumnos suele ser la **constancia impresa/PDF de CURP**, que es lo que se verifica visualmente.

Recomendación:
1. Preguntar a DII/Servicios Escolares (P3) si la UPM ya tiene acceso a un servicio de validación de CURP mediante el gobierno estatal o la SEP, y con qué requisitos.
2. Mientras tanto, MVP con **validación local** (estructura de 18 caracteres, fecha de nacimiento válida, entidad, dígito verificador) + **comparación con los datos capturados** + **verificación manual** con evidencia. La clase `App\Core\Support\Curp` se implementa en el Sprint 4.
3. Si se obtiene acceso, se agrega como método `renapo` sin cambiar el flujo (ya está previsto en `verificaciones_documento.metodo`).
