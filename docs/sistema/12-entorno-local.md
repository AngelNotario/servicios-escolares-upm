# 12 · Entorno local (Windows)

> **Nota (13/11/2026):** el entorno estándar del repositorio institucional es Docker (`make dev`, ver [`docs/desarrollo.md`](../desarrollo.md)). Lo que sigue describe la instalación nativa en Windows que se usó al inicio; sigue sirviendo si no se puede usar Docker. Las pruebas usan la base `escolares_testing`.

Configuración real de la PC de desarrollo (2026-10-09):

| Herramienta | Versión | Dónde | Nota |
|---|---|---|---|
| PHP | **8.4.26** NTS x64 | `C:\php84` | Separado de XAMPP (ADR-003). `php.ini` con pdo_pgsql, pgsql, intl, mbstring, zip, gd, curl, sodium; `memory_limit=512M`; zona `America/Mexico_City` |
| PHP de XAMPP | 8.2.12 | `C:\xampp\php` | Sin cambios; lo sigue usando Apache para otros proyectos |
| PostgreSQL | 18.6 | servicio `postgresql-x64-18` | Bases `se_local` y `se_testing`, usuario `se_app` |
| Composer | 2.8 | `C:\composer` | Usa el `php` del PATH |
| Node / npm | 24 / 11 | | Vite 8 |
| Git | 2.50 | | |

## PATH
El perfil de PowerShell (`Documents\WindowsPowerShell\profile.ps1`) antepone `C:\php84` y `C:\Program Files\PostgreSQL\18\bin`. Por eso **en cualquier PowerShell nueva `php -v` da 8.4**. En `cmd` o en otras terminales hay que anteponerlo a mano: `set PATH=C:\php84;%PATH%`.

## Desde cero (otra PC, p. ej. la de José Alberto)
1. PHP 8.3+ con `pdo_pgsql` (o PHP 8.4 portátil como arriba), Composer, Node 20+, Git, PostgreSQL 15+.
2. Base local (pide la contraseña de `postgres`):
   ```powershell
   psql -U postgres -h 127.0.0.1 -v pass=UNA_CONTRASENA -f scripts\crear-bd-local.sql
   ```
   (`scripts/crear-bd-local.sql` está en `UPM/scripts`; es idempotente.)
3. Clonar el repo y:
   ```powershell
   composer install
   copy .env.example .env      # poner DB_PASSWORD
   php artisan key:generate
   npm ci; npm run build
   php artisan migrate --seed
   php artisan test
   ```
> El script `UPM/scripts/instalar-s2-05.ps1` hace todo esto desde cero (solo se usó para crear el repo la primera vez).

## Día a día
```powershell
cd C:\xampp\htdocs\UPM\servicios-escolares
php artisan serve          # http://127.0.0.1:8000
npm run dev                # en otra terminal, recarga en caliente de CSS/JS
```
Usuarios demo (`APP_ENV=local`, contraseña `password`): `alumno@demo.test`, `control.escolar@demo.test`, `secretaria.academica@demo.test`, `admin@demo.test`.

Antes de cada commit:
```powershell
php vendor\bin\pint
php vendor\bin\phpstan analyse
php artisan test
```

## Problemas conocidos
- **`composer.bat` y el `^`**: en Windows, `composer require paquete:^1.0` pierde el `^` (cmd lo toma como escape). Usar `composer require paquete` (Composer elige y fija la versión) o comillas dobles: `"paquete:^1.0"`.
- Los mensajes de PostgreSQL salen en español: en pruebas, comparar **SQLSTATE** (p. ej. `55P03`), no el texto.
