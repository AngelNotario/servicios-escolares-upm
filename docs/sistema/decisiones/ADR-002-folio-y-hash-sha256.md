# ADR-002 · Folio del trámite + código de verificación + SHA-256 del documento emitido

- **Estado:** Propuesta (pregunta 1 de la exposición: ¿aprueban folio SHA-256?)
- **Fecha:** 2026-10-09
- **Decide:** residentes + Servicios Escolares + DII

## Contexto
Se quiere que cualquiera pueda comprobar que un documento emitido por el sistema es auténtico y no fue alterado (idea del trabajo de Guzmán Enríquez, 2020). Problema técnico: **un PDF no puede contener su propio hash**, porque escribirlo dentro cambia el archivo y por tanto el hash.

## Decisión
Tres identificadores con funciones distintas:
1. **Folio `SE-AAAA-XXXX`** — identifica el trámite (legible para personas).
2. **Código de verificación (UUID)** — impreso en el PDF y en un QR que apunta a `/verificar/{codigo}`; no adivinable.
3. **SHA-256 del PDF final** — calculado *después* de generar el archivo (`hash_file('sha256', $ruta)`) y guardado en `documentos_emitidos.sha256`; no se imprime en el documento.

Verificación: por código/QR (muestra datos y estado vigente/revocado) o subiendo el PDF (se recalcula el hash y se compara).

## Alternativas consideradas
- **Usar el hash como folio impreso** — imposible de forma consistente por el problema descrito.
- **Firma electrónica avanzada (e.firma / PAdES)** — más fuerte jurídicamente; requiere certificado institucional. Queda como mejora futura si la UPM lo tiene.

## Consecuencias
- Integridad verificable sin infraestructura extra.
- Un PDF re-guardado o impreso y escaneado no coincidirá por hash; para eso sirve la verificación por código/QR.
- `/verificar` necesita *rate limit* y mostrar solo datos mínimos (protección de datos personales).
