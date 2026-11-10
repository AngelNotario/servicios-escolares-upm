# Cómo se construye el sistema

Guía para el equipo que desarrolla Servicios Escolares sobre este entorno.
El servidor de pruebas es el CT 100 (`escolares.upm.edu.mx`); aquí **no se
edita código a mano**. Todo entra por Git.

```
 laptop del alumno                    GitHub                    CT 100 (pruebas)
 ─────────────────                    ──────                    ───────────────
 docker compose -f \                  repo privado              escolares-deploy.timer
   docker-compose.dev.yml  ──push──▶  rama feat/…  ──PR──▶ main ──cada 3 min──▶ git pull
 http://localhost:8000                                       + migrate + assets
                                                             + reinicio de workers
                                                                     │
                                                          https://escolares.upm.edu.mx
```

- **`main` es lo que se ve en el sitio de pruebas.** Cada push a `main` se
  despliega solo en menos de 3 minutos.
- Las ramas `feat/…`, `fix/…` **no** se despliegan. Se integran por *pull
  request* revisado por otra persona.
- El servidor **solo ejecuta** lo que está en `main`. Si hace falta un cambio
  urgente, se hace en una rama y se integra igual.

## 1. Lo que necesitas en tu equipo

| Herramienta | Para qué | Nota |
|---|---|---|
| Git | versionar y subir cambios | `git --version` |
| Docker Desktop | correr PHP 8.3 + PostgreSQL 16 sin instalar nada más | Windows/Mac; en Linux, Docker Engine + Compose |
| VS Code (o tu editor) | editar | extensiones útiles: PHP Intelephense, Laravel Blade, Tailwind CSS |

No necesitas PHP, Composer ni Node instalados: viven dentro de los contenedores.
Se necesitan ~5 GB libres y 4 GB de RAM para Docker.

## 2. Primer arranque

```bash
git clone git@github.com:dsdelao/escolares.git
cd escolares

cp src/.env.example src/.env       # solo se usa APP_KEY; lo demás llega del compose

make dev                            # construye y levanta en http://localhost:8000
make dev-init                       # genera APP_KEY, crea las tablas y compila assets
```

Abre <http://localhost:8000>. Debe salir la portada de Laravel (o la que haya
en `src/resources/views/welcome.blade.php`).

Comandos del día a día:

| Comando | Qué hace |
|---|---|
| `make dev` | levanta el entorno local |
| `make dev-logs` | logs de PHP en vivo |
| `make dev-shell` | shell dentro del contenedor |
| `make artisan CMD="make:model Alumno -mcr"` | artisan |
| `make dev-reset` | borra la base local y la vuelve a crear |
| `make test` | corre PHPUnit |
| `make lint` | formatea con Pint |
| `make dev-down` | apaga (conserva la base) |

La base local escucha en `localhost:5433` (usuario `escolares`, contraseña
`escolares`) por si quieres verla con DBeaver o pgAdmin.

## 3. Dónde va cada cosa

```
src/
├── app/
│   ├── Http/Controllers/     controladores (un archivo por módulo)
│   ├── Models/               modelos Eloquent (Alumno, Materia, Inscripcion…)
│   └── Policies/             permisos por rol
├── database/migrations/      cambios de esquema (nunca editar una ya aplicada)
├── resources/views/          Blade; layouts en views/layouts/
├── resources/css|js/         Tailwind y JS (Vite)
├── routes/web.php            rutas del sitio
└── tests/                    PHPUnit (Feature para flujos completos)
```

Recorrido mínimo para un módulo nuevo:

```bash
make artisan CMD="make:model Alumno -mcr"   # modelo + migración + controlador + resource
make artisan CMD="migrate"
```

y la ruta en `src/routes/web.php`.

## 4. Reglas del equipo

1. **Nunca subas `src/.env`, `vendor/`, `node_modules/` ni `src/public/build/`.**
   Ya están en `.gitignore`; si `git status` te los muestra, algo se rompió.
2. **Una migración aplicada no se edita**: se corrige con otra migración.
   En el servidor de pruebas esto importa porque la base tiene datos de prueba.
3. **`vendor/` y `node_modules/` no se versionan**; `composer.lock` y
   `package-lock.json` **sí**, para que todos compilen lo mismo.
4. **Imágenes nuevas en `.webp`** (convención institucional). PDF, DOC, XLS,
   PPT y ZIP no van a Git: van al almacenamiento o a `storage/`.
5. **Antes de pedir revisión:** `make lint` y `make test` en verde.
6. **Nombres y comentarios en español**, código (clases, variables) en inglés
   como el resto de Laravel. Fechas y montos: `America/Mexico_City` y centavos
   enteros, nunca `float` para dinero.
7. **Nada de secretos en el repo** (contraseñas, tokens, llaves). Van en `.env`
   o se piden al responsable.

## 5. Cómo llega tu cambio al sitio de pruebas

```bash
git switch -c feat/inscripciones
# … trabajas …
git add -A && git commit -m "Inscripciones: alta y listado"
git push -u origin feat/inscripciones
```

Se abre el *pull request* contra `main`. Cuando se aprueba y se fusiona, el CT
100 lo detecta en ≤3 min, corre `composer install` si cambió `composer.json`,
aplica migraciones, compila assets si cambiaron y reinicia los workers.

- Si algo falla, `deploy.sh` **revierte el código** al commit anterior y deja el
  error en el log. Las migraciones **no** se revierten solas: si la migración
  dejó la base a medias hay que arreglarla a mano.
- Para ver qué pasó: `make deploy-status` (desde el servidor) o el aviso al
  responsable.

El sitio de pruebas está protegido con usuario y contraseña (basic auth). Te los
da el responsable del proyecto; no se escriben en el repo.

## 6. Problemas comunes

| Síntoma | Causa / solución |
|---|---|
| `port is already allocated` en 8000 u 8080 | otro servicio en tu equipo; cámbialo en `docker-compose.dev.yml` |
| `npm` falla al compilar assets | borra `src/node_modules` y `src/package-lock.json`, vuelve a `make assets` |
| Permisos raros en Linux (`storage/` de root) | `sudo chown -R $USER:$USER src/storage src/bootstrap/cache` y evita `sudo` con Docker |
| `SQLSTATE[08006]` al migrar | la base aún no está lista: `docker compose -f docker-compose.dev.yml ps` y espera el *healthy* |
| `APP_KEY` vacía | `make dev-init` |
| Docker se queda sin espacio | `docker system prune -a` (borra imágenes sin usar) |
| No abre `https://escolares.upm.edu.mx` desde tu red | es un sitio público con Cloudflare; si estás en la LAN y tu DNS lo manda a `.253`, usa la CA interna o entra por la URL pública |

## 7. Referencia del servidor

El detalle del CT (TLS interno, túnel, basic auth, WireGuard, respaldos) está en
el `README.md` de la raíz y en la ficha del CT en la base de conocimiento.

## 8. Comprobar que tu cambio llegó al sitio

Después de fusionar a `main`, en menos de 3 minutos el servidor lo despliega:

- `make deploy-status` — últimas 30 líneas del log del despliegue.
- `make deploy` — revisa y despliega ahora mismo, sin esperar al timer.
- `https://escolares.upm.edu.mx` — recarga con tu usuario de basic auth
  (`Ctrl+F5` para no quedarte con el HTML en caché).

Si el despliegue falló, `deploy.sh` revirtió el código: revisa el log, corrige
en una rama y vuelve a integrar. Las migraciones no se revierten solas.
