# ADR-007 · Diseño provisional basado en información pública y configurable

- **Estado:** Aceptada
- **Fecha:** 2026-12-07
- **Decide:** residente (Ángel Eduardo Notario Posadas)

## Contexto
Servicios Escolares no ha proporcionado documentación de sus procesos. La única fuente disponible, además de la visita del
22/10/2026, es el sitio público de la UPM. Esperar la información detiene el desarrollo; programarla como regla fija
obliga a reescribir cuando el área la corrija.

## Decisión
1. El diseño funcional se basa en el sitio público y se documenta como **provisional** (doc 15), con fuente y fecha de cada dato.
2. Todo lo que cambia por ciclo o puede cambiar al confirmarse (oferta, modalidades, periodos, convocatorias, documentos
   solicitados, formatos, enlaces y umbrales) es un **catálogo o parámetro editable** por el administrador en `/admin`, con bitácora.
3. Los datos del sitio se cargan como datos iniciales idempotentes que no sobrescriben ediciones.
4. Las reglas que no se pueden deducir del sitio no se implementan; quedan como preguntas `P37–P42`.

## Consecuencias
- Corregir la información es, en la mayoría de los casos, editar datos y no desplegar código.
- La pantalla de configuración muestra explícitamente lo pendiente (programas sin modalidad, parámetros sin valor).
- Riesgo: datos públicos desactualizados o contradictorios (p. ej. gratuidad). Se mitiga marcando la fuente y preguntando al área.
