@echo off
rem Apaga el sistema local. Los datos se conservan; instalar.bat lo vuelve a encender.
cd /d "%~dp0"
docker compose -f docker-compose.dev.yml down
pause
