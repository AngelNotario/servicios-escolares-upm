<#
.SYNOPSIS
  Instala y levanta el Sistema de Servicios Escolares (UPM) en Windows, sin comandos.

.DESCRIPTION
  1. Verifica e instala lo necesario: winget, Git, WSL 2 y Docker Desktop.
  2. Obtiene el código: usa la carpeta donde está este script; si no la hay, clona el repositorio.
  3. Si es un clon limpio en main, lo actualiza (git pull --ff-only).
  4. Levanta PHP 8.3 + PostgreSQL 16 en Docker (docker-compose.dev.yml), instala dependencias PHP,
     genera APP_KEY, corre migraciones, carga los datos de demostración y compila estilos (Vite).
  5. Comprueba que el sistema responde y abre el navegador.

  Se puede volver a ejecutar las veces que sea: solo hace lo que falta. Registro: %TEMP%\escolares-instalador.log

.PARAMETER Carpeta       Dónde clonar si no se ejecuta dentro del repositorio (por defecto %USERPROFILE%\escolares).
.PARAMETER Repo          URL del repositorio a clonar.
.PARAMETER SinDemo       No carga usuarios ni datos de demostración.
.PARAMETER Reiniciar     Borra la base local y la crea de nuevo (pierde los datos locales).
.PARAMETER SinActualizar No hace git pull.
.PARAMETER SinNavegador  No abre el navegador al terminar.
#>
[CmdletBinding()]
param(
    [string]$Carpeta = (Join-Path $env:USERPROFILE 'escolares'),
    [string]$Repo = 'https://github.com/dsdelao/escolares.git',
    [switch]$SinDemo,
    [switch]$Reiniciar,
    [switch]$SinActualizar,
    [switch]$SinNavegador
)

# Los programas externos (git, docker) escriben avisos normales en stderr: no deben detener el script.
# Cada paso revisa el código de salida y se detiene con un mensaje claro si algo falla.
$ErrorActionPreference = 'Continue'
$ProgressPreference = 'SilentlyContinue'
$Registro = Join-Path $env:TEMP 'escolares-instalador.log'
try { Start-Transcript -Path $Registro -Force | Out-Null } catch { }

function Paso([string]$t) { Write-Host ''; Write-Host "==> $t" -ForegroundColor Cyan }
function Ok([string]$t) { Write-Host "    [ok] $t" -ForegroundColor Green }
function Aviso([string]$t) { Write-Host "    [!] $t" -ForegroundColor Yellow }
function Detener([string]$t, [int]$codigo = 1) {
    Write-Host ''
    Write-Host "    [x] $t" -ForegroundColor Red
    Write-Host "    Registro completo: $Registro"
    try { Stop-Transcript | Out-Null } catch { }
    if ($Host.Name -eq 'ConsoleHost') { Read-Host 'Presiona Enter para cerrar' | Out-Null }
    exit $codigo
}

# Ejecuta un programa mostrando su salida con sangría y devuelve SOLO su código de salida.
function Ejecutar([string]$Programa, [string[]]$Argumentos) {
    & $Programa @Argumentos 2>&1 | ForEach-Object { Write-Host "      $_" }
    return $LASTEXITCODE
}
function EjecutarCallado([string]$Programa, [string[]]$Argumentos) {
    & $Programa @Argumentos 2>&1 | Out-Null
    return $LASTEXITCODE
}

function Existe([string]$comando) { [bool](Get-Command $comando -ErrorAction SilentlyContinue) }

function RefrescarPath {
    $maquina = [Environment]::GetEnvironmentVariable('Path', 'Machine')
    $usuario = [Environment]::GetEnvironmentVariable('Path', 'User')
    $env:Path = "$maquina;$usuario"
    foreach ($extra in @("$env:ProgramFiles\Git\cmd", "$env:ProgramFiles\Docker\Docker\resources\bin")) {
        if ((Test-Path $extra) -and ($env:Path -notlike "*$extra*")) { $env:Path += ";$extra" }
    }
}

function InstalarConWinget([string]$id, [string]$nombre) {
    if (-not (Existe 'winget')) {
        Detener "No está winget (Instalador de aplicaciones de Microsoft). Instálalo desde Microsoft Store ('App Installer') e intenta de nuevo, o instala $nombre a mano."
    }
    Write-Host "    Instalando $nombre con winget (puede pedir permiso de administrador)..."
    $c = Ejecutar 'winget' @('install', '--id', $id, '-e', '--silent', '--accept-source-agreements', '--accept-package-agreements')
    # -1978335189 = ya instalado; -1978335135 = ya instalado, sin actualización disponible
    if ($c -ne 0 -and $c -ne -1978335189 -and $c -ne -1978335135) { Detener "winget no pudo instalar $nombre (código $c)." }
    RefrescarPath
}

function RaizDelRepositorio([string]$dir) {
    if ($dir -and (Test-Path (Join-Path $dir 'docker-compose.dev.yml')) -and (Test-Path (Join-Path $dir 'src\artisan'))) { return (Resolve-Path $dir).Path }
    return $null
}

function PuertoOcupado([int]$p) {
    [bool](Get-NetTCPConnection -State Listen -LocalPort $p -ErrorAction SilentlyContinue)
}

function EsperarHttp([string]$url, [int]$segundos) {
    $limite = (Get-Date).AddSeconds($segundos)
    while ((Get-Date) -lt $limite) {
        try { $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 10; return [int]$r.StatusCode }
        catch {
            if ($_.Exception.Response) { return [int]$_.Exception.Response.StatusCode }
            Start-Sleep -Seconds 3
        }
    }
    return 0
}

Write-Host '=============================================================' -ForegroundColor Cyan
Write-Host ' Sistema de Servicios Escolares (UPM) - instalación automática' -ForegroundColor Cyan
Write-Host '=============================================================' -ForegroundColor Cyan

RefrescarPath

# --- 1. Git -------------------------------------------------------------------
Paso 'Git'
if (-not (Existe 'git')) { InstalarConWinget 'Git.Git' 'Git' }
if (-not (Existe 'git')) { Detener 'Git se instaló pero no aparece en esta ventana. Cierra y vuelve a ejecutar el instalador.' }
Ok ((& git --version) -join ' ')

# --- 2. Docker ----------------------------------------------------------------
Paso 'Docker'
$requiereReinicio = $false
if (-not (Existe 'docker')) {
    & wsl.exe --status 2>&1 | Out-Null
    if ($LASTEXITCODE -ne 0) {
        Write-Host '    Activando WSL 2 (lo necesita Docker Desktop; pedirá permiso de administrador)...'
        try { Start-Process -FilePath 'wsl.exe' -ArgumentList '--install', '--no-distribution' -Verb RunAs -Wait } catch { Detener 'No se pudo activar WSL 2 (se canceló el permiso de administrador).' }
        $requiereReinicio = $true
    }
    InstalarConWinget 'Docker.DockerDesktop' 'Docker Desktop'
    $requiereReinicio = $true
}
if ($requiereReinicio) {
    Aviso 'Se instaló WSL 2 y/o Docker Desktop. Windows necesita reiniciarse para terminar.'
    Detener 'Reinicia la computadora, abre Docker Desktop una vez para aceptar sus términos y vuelve a ejecutar este instalador.' 3
}

if ((EjecutarCallado 'docker' @('info')) -ne 0) {
    $exe = Join-Path $env:ProgramFiles 'Docker\Docker\Docker Desktop.exe'
    if (Test-Path $exe) {
        Write-Host '    Iniciando Docker Desktop...'
        Start-Process -FilePath $exe | Out-Null
    }
    $limite = (Get-Date).AddMinutes(4)
    while ((EjecutarCallado 'docker' @('info')) -ne 0) {
        if ((Get-Date) -gt $limite) { Detener 'Docker Desktop no arrancó en 4 minutos. Ábrelo, espera a que diga "Engine running" y vuelve a ejecutar.' }
        Start-Sleep -Seconds 5
    }
}
if ((EjecutarCallado 'docker' @('compose', 'version')) -ne 0) { Detener 'Docker no trae "docker compose". Actualiza Docker Desktop.' }
Ok ("Docker " + ((& docker version --format '{{.Server.Version}}') -join '') + ", " + ((& docker compose version --short) -join ''))

# --- 3. Código ----------------------------------------------------------------
Paso 'Código del sistema'
$candidatos = @()
if ($PSScriptRoot) { $candidatos += (Split-Path $PSScriptRoot -Parent), $PSScriptRoot }
try { $exeDir = Split-Path ([Diagnostics.Process]::GetCurrentProcess().MainModule.FileName) -Parent; $candidatos += $exeDir, (Split-Path $exeDir -Parent) } catch { }
$candidatos += (Get-Location).Path, $Carpeta
$Raiz = $null
foreach ($c in $candidatos) { $Raiz = RaizDelRepositorio $c; if ($Raiz) { break } }

if (-not $Raiz) {
    Write-Host "    Clonando $Repo en $Carpeta (si el repositorio es privado, Git abrirá el inicio de sesión de GitHub)..."
    if ((Ejecutar 'git' @('clone', $Repo, $Carpeta)) -ne 0) { Detener "No se pudo clonar $Repo. Revisa tu acceso al repositorio." }
    $Raiz = RaizDelRepositorio $Carpeta
    if (-not $Raiz) { Detener "El repositorio clonado no tiene docker-compose.dev.yml ni src\artisan." }
}
Set-Location $Raiz
Ok $Raiz

# Clones hechos en Windows antes de .gitattributes tienen los scripts de los contenedores con CRLF, y
# Linux no los ejecuta. Se dejan en LF (el repositorio ya los guarda así). Git conserva datos viejos del
# índice para esos archivos y los marcaría como modificados aunque el contenido sea idéntico: si no hay
# diferencia real, se refresca su entrada con un "git add" sin efecto.
Get-ChildItem -Path (Join-Path $Raiz 'docker') -Recurse -File | Where-Object { $_.Extension -in '.sh', '.php', '.ini', '' -or $_.Name -eq 'Dockerfile' } | ForEach-Object {
    $texto = [IO.File]::ReadAllText($_.FullName)
    if ($texto.Contains("`r`n")) { [IO.File]::WriteAllText($_.FullName, $texto.Replace("`r`n", "`n")); Write-Host "    LF: $($_.Name)" }
}
if (Test-Path (Join-Path $Raiz '.git')) {
    foreach ($linea in (& git status --porcelain -- docker 2>$null)) {
        $archivo = $linea.Substring(3).Trim()
        if ($linea.StartsWith(' M')) {
            & git diff --quiet -- $archivo 2>$null
            if ($LASTEXITCODE -eq 0) { & git add -- $archivo 2>$null }   # solo si el contenido es idéntico
        }
    }
    & git update-index -q --refresh 2>$null | Out-Null
}

if (-not $SinActualizar -and (Test-Path (Join-Path $Raiz '.git'))) {
    $rama = (& git rev-parse --abbrev-ref HEAD 2>$null) -join ''
    $sucio = (& git status --porcelain 2>$null) -join ''
    if ($rama -eq 'main' -and -not $sucio) {
        if ((Ejecutar 'git' @('pull', '--ff-only')) -eq 0) { Ok ("Actualizado a " + ((& git log -1 --format='%h %s') -join '')) }
        else { Aviso 'No se pudo actualizar (sin red o sin acceso). Sigo con la versión local.' }
    } else {
        Aviso "No actualizo: rama '$rama'$(if ($sucio) { ' con cambios sin guardar' }). Sigo con la versión local."
    }
}

# --- 4. Puertos ---------------------------------------------------------------
Paso 'Puertos'
$compose = @('compose', '-f', 'docker-compose.dev.yml')
$appCorriendo = ((& docker @compose ps -q app 2>$null) -join '').Trim()
if ($appCorriendo) {
    $pub = ((& docker @compose port app 8000 2>$null) -join '')
    $env:ESCOLARES_PUERTO = if ($pub -match ':(\d+)$') { $Matches[1] } else { '8000' }
    $pubBd = ((& docker @compose port db 5432 2>$null) -join '')
    $env:ESCOLARES_PUERTO_BD = if ($pubBd -match ':(\d+)$') { $Matches[1] } else { '5433' }
} else {
    $env:ESCOLARES_PUERTO = (@(8000, 8080, 8081, 8090, 8888) | Where-Object { -not (PuertoOcupado $_) } | Select-Object -First 1)
    $env:ESCOLARES_PUERTO_BD = (@(5433, 5434, 5435, 55432) | Where-Object { -not (PuertoOcupado $_) } | Select-Object -First 1)
    if (-not $env:ESCOLARES_PUERTO -or -not $env:ESCOLARES_PUERTO_BD) { Detener 'No hay puertos libres para el sistema (8000/8080/... y 5433/5434/...).' }
}
$Url = "http://localhost:$($env:ESCOLARES_PUERTO)"
Ok "Sistema en $Url · PostgreSQL en localhost:$($env:ESCOLARES_PUERTO_BD) (usuario y contraseña: escolares)"

# --- 5. Contenedores y base de datos -----------------------------------------
Paso 'Contenedores (PHP 8.3 + PostgreSQL 16)'
$envApp = Join-Path $Raiz 'src\.env'
if (-not (Test-Path $envApp)) { Copy-Item (Join-Path $Raiz 'src\.env.example') $envApp; Ok 'src\.env creado desde .env.example' }
if ($Reiniciar) {
    Aviso 'Borrando la base local (-Reiniciar)...'
    Ejecutar 'docker' ($compose + @('down', '-v')) | Out-Null
}
if ((Ejecutar 'docker' ($compose + @('up', '-d', '--build'))) -ne 0) { Detener 'Docker no pudo construir o levantar los contenedores (ver arriba).' }

Write-Host '    Esperando a que el servidor PHP responda (la primera vez instala dependencias, puede tardar varios minutos)...'
if ((EsperarHttp "$Url/up" 900) -eq 0) {
    Ejecutar 'docker' ($compose + @('logs', '--tail', '40', 'app')) | Out-Null
    Detener 'El contenedor app no respondió en 15 minutos (ver los logs de arriba).'
}
Ok 'Servidor PHP en marcha'

Paso 'Dependencias PHP (composer install)'
if ((Ejecutar 'docker' ($compose + @('exec', '-T', 'app', 'composer', 'install', '--no-interaction', '--prefer-dist', '--no-progress'))) -ne 0) { Detener 'composer install falló (ver arriba).' }
Ok 'Dependencias al día'

Paso 'Base de datos'
$contenidoEnv = [IO.File]::ReadAllText($envApp)
if ($contenidoEnv -notmatch '(?m)^APP_KEY=base64:') {
    if ((Ejecutar 'docker' ($compose + @('exec', '-T', 'app', 'php', 'artisan', 'key:generate', '--force'))) -ne 0) { Detener 'No se pudo generar APP_KEY.' }
}
$existePruebas = ((& docker @compose exec -T db psql -U escolares -d escolares -tAc "SELECT 1 FROM pg_database WHERE datname='escolares_testing'" 2>$null) -join '').Trim()
if ($existePruebas -ne '1') { EjecutarCallado 'docker' ($compose + @('exec', '-T', 'db', 'createdb', '-U', 'escolares', 'escolares_testing')) | Out-Null }
$migrar = if ($Reiniciar) { 'migrate:fresh' } else { 'migrate' }
if ((Ejecutar 'docker' ($compose + @('exec', '-T', 'app', 'php', 'artisan', $migrar, '--force'))) -ne 0) { Detener 'Las migraciones fallaron (ver arriba).' }
if (-not $SinDemo) {
    if ((Ejecutar 'docker' ($compose + @('exec', '-T', 'app', 'php', 'artisan', 'db:seed', '--force'))) -ne 0) { Detener 'La carga de datos de demostración falló (ver arriba).' }
    Ok 'Tablas y datos de demostración listos'
} else { Ok 'Tablas listas (sin datos de demostración; el primer administrador se crea en /instalacion)' }

# --- 6. Estilos (Vite) --------------------------------------------------------
Paso 'Estilos y scripts (Vite)'
$manifiesto = Join-Path $Raiz 'src\public\build\manifest.json'
$fuentes = @(Get-ChildItem (Join-Path $Raiz 'src\resources') -Recurse -File -Include *.scss, *.css, *.js) + @(Get-Item (Join-Path $Raiz 'src\package.json'), (Join-Path $Raiz 'src\vite.config.js'))
$ultimaFuente = ($fuentes | Measure-Object -Property LastWriteTime -Maximum).Maximum
if ((Test-Path $manifiesto) -and ((Get-Item $manifiesto).LastWriteTime -gt $ultimaFuente)) {
    Ok 'Ya compilados y al día'
} else {
    $src = Join-Path $Raiz 'src'
    $c = Ejecutar 'docker' @('run', '--rm', '-e', 'npm_config_cache=/tmp/.npm', '-v', "${src}:/app", '-w', '/app', 'node:22-alpine', 'sh', '-c', 'npm ci --no-audit --no-fund && npm run build')
    if ($c -ne 0) { Detener 'No se pudieron compilar los estilos (ver arriba).' }
    Ok 'Compilados'
}
Ejecutar 'docker' ($compose + @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')) | Out-Null

# --- 7. Verificación ----------------------------------------------------------
Paso 'Verificación'
$fallas = 0
foreach ($ruta in '/', '/login', '/oferta') {
    $codigo = EsperarHttp "$Url$ruta" 60
    if ($codigo -eq 200) { Ok "$ruta responde 200" } else { Aviso "$ruta responde $codigo"; $fallas++ }
}
if ($fallas -gt 0) { Detener 'El sistema levantó pero alguna página no responde bien. Revisa: docker compose -f docker-compose.dev.yml logs app' }

Write-Host ''
Write-Host '=============================================================' -ForegroundColor Green
Write-Host " Listo: $Url" -ForegroundColor Green
Write-Host '=============================================================' -ForegroundColor Green
if (-not $SinDemo) {
    Write-Host ' Cuentas de demostración (contraseña: password):'
    Write-Host '   admin@demo.test              Configuración (catálogos, parámetros, bitácora)'
    Write-Host '   control.escolar@demo.test    Bandeja de trabajo y revisión de documentos'
    Write-Host '   secretaria.academica@demo.test'
    Write-Host '   docente@demo.test            Mis grupos (captura de calificaciones)'
    Write-Host '   alumno@demo.test             Mi trayectoria'
    Write-Host '   aspirante@demo.test          Solicitud de ingreso desde cero'
}
Write-Host ''
Write-Host ' Apagar: detener.bat (conserva los datos). Volver a encender o actualizar: instalar.bat'
Write-Host " Registro: $Registro"
try { Stop-Transcript | Out-Null } catch { }
if (-not $SinNavegador) { Start-Process $Url }
exit 0
