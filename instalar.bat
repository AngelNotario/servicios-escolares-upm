@echo off
rem Instala y levanta el Sistema de Servicios Escolares (UPM). Doble clic y listo.
rem Verifica e instala Git y Docker Desktop si faltan. Opciones: instalar.bat -SinDemo / -Reiniciar / -SinActualizar
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\instalar.ps1" %*
set CODIGO=%ERRORLEVEL%
if not "%CODIGO%"=="0" pause
exit /b %CODIGO%
