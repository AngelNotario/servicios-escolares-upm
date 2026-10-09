# S2-02 · Subdominio `servicios-escolares.upm.edu.mx` con TLS detrás del proxy

**Lo ejecuta:** DII (DNS y proxy institucional). **Estado:** runbook listo.

## Flujo
```
Navegador ──HTTPS──▶ Proxy institucional (TLS, certificado) ──HTTP──▶ CT :80 nginx ──▶ php8.4-fpm
```

## 1. DNS (DII)
Registro `A` (o `CNAME`) `servicios-escolares.upm.edu.mx` → IP pública del proxy institucional.

## 2. Proxy institucional (DII)
Lo que debe hacer, sea nginx, HAProxy u otro:
- Certificado válido para el subdominio (Let's Encrypt o el institucional); redirigir 80 → 443.
- Reenviar a `http://<IP-del-CT>:80` con las cabeceras:
  `Host`, `X-Forwarded-For`, `X-Forwarded-Proto: https`, `X-Forwarded-Host`, `X-Forwarded-Port: 443`.
- `client_max_body_size` ≥ **20 MB** (carga de documentos).
- HSTS: `Strict-Transport-Security: max-age=31536000`.

Ejemplo si el proxy es nginx:
```nginx
server {
    listen 443 ssl http2;
    server_name servicios-escolares.upm.edu.mx;
    ssl_certificate     /etc/letsencrypt/live/servicios-escolares.upm.edu.mx/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/servicios-escolares.upm.edu.mx/privkey.pem;
    add_header Strict-Transport-Security "max-age=31536000" always;
    client_max_body_size 20m;

    location / {
        proxy_pass http://<IP-del-CT>;
        proxy_set_header Host              $host;
        proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-Host  $host;
        proxy_set_header X-Forwarded-Port  443;
    }
}
```

## 3. nginx dentro del CT
`/etc/nginx/sites-available/servicios-escolares`:
```nginx
server {
    listen 80;
    server_name servicios-escolares.upm.edu.mx;
    root /opt/servicios-escolares/app/public;
    index index.php;
    client_max_body_size 20m;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```
```bash
ln -s /etc/nginx/sites-available/servicios-escolares /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

## 4. Laravel (`.env` de producción)
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://servicios-escolares.upm.edu.mx
TRUSTED_PROXIES=<IP-del-proxy>
SESSION_SECURE_COOKIE=true
```
`TRUSTED_PROXIES` lo lee `AppServiceProvider` (vía `config/escolares.php`). Sin esto Laravel genera enlaces `http://` y las cookies seguras fallan.

## Verificación
- [ ] `curl -I https://servicios-escolares.upm.edu.mx/up` → `200`
- [ ] El certificado es válido (navegador sin advertencias)
- [ ] El formulario de login apunta a `https://…` (ver código fuente)
- [ ] `http://` redirige a `https://`
