# ADR-003 · Laravel 13 con PHP 8.4, PHPUnit y paquetes mínimos

- **Estado:** Aceptada (residente) · pendiente de visto bueno del asesor
- **Fecha:** 2026-10-09
- **Decide:** Ángel Eduardo Notario Posadas

## Contexto
La versión estable vigente es Laravel 13 (13.35 al 2026-10-09) y exige PHP ≥ 8.3. El XAMPP local trae PHP 8.2.12. Producción será Debian 13, que trae PHP 8.4.

## Decisión
1. **Laravel 13** y **PHP 8.4** en todos los entornos: local (`C:\php84`, junto a XAMPP sin modificarlo), CI y producción.
2. **PHPUnit** (incluido en Laravel) en vez de Pest.
3. Paquetes solo cuando se usan:
   - Ahora: `laravel/fortify` (login, recuperación de contraseña), `spatie/laravel-permission` (roles/permisos), `larastan/larastan` (dev).
   - Sprint 5: DomPDF, generador de código de barras, QR.
   - Sprint 6: Chart.js.
4. Front: Bootstrap 5.3 + Sass por npm/Vite; se elimina Tailwind del esqueleto.

## Alternativas consideradas
- **Laravel 12 con PHP 8.2** — compatible con XAMPP, pero su soporte de seguridad termina a principios de 2027, cuando el sistema apenas estaría en producción.
- **Actualizar XAMPP** — rompería otros proyectos locales que dependen de 8.2.
- **Laravel Herd / Laragon** — válidos, pero agregan otra herramienta; un PHP portátil es más simple y reproducible.
- **Pest** — sintaxis más corta, pero es una dependencia más sin beneficio funcional.
- **Breeze/Jetstream** — traen Tailwind o Livewire/Inertia; Fortify da el backend de autenticación y deja las vistas en Bootstrap.

## Consecuencias
- En PowerShell, `php` es 8.4 (perfil del usuario antepone `C:\php84` al PATH). Apache de XAMPP sigue con su PHP 8.2: para esta app se usa `php artisan serve`.
- Misma versión de PHP en local y producción: menos sorpresas.
- `composer.bat` en Windows interpreta `^` como escape: no pasar restricciones con `^` en la línea de comandos.
