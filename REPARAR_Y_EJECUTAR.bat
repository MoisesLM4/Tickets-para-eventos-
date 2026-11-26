@echo off
setlocal
color 0A
title Entradas Peru - Reparar y ejecutar Laravel

echo ================================================
echo   ENTRADAS PERU - PREPARAR PROYECTO
 echo ================================================
echo.

where php >nul 2>&1
if errorlevel 1 (
  echo [ERROR] PHP no esta en el PATH.
  echo Abre XAMPP y usa la terminal de VS Code con PHP configurado.
  pause
  exit /b 1
)

if not exist artisan (
  echo [ERROR] Ejecuta este archivo desde la carpeta raiz del proyecto Laravel.
  pause
  exit /b 1
)

if not exist .env (
  echo [1/7] Creando .env...
  copy /Y .env.example .env >nul
) else (
  echo [1/7] .env ya existe.
)

echo [2/7] Limpiando cache de Laravel...
php artisan optimize:clear
if errorlevel 1 goto error

echo [3/7] Generando APP_KEY si falta...
php artisan key:generate --force
if errorlevel 1 goto error

echo [4/7] Ejecutando migraciones y datos de demostracion...
php artisan migrate:fresh --seed
if errorlevel 1 goto error

echo [5/7] Creando enlace de storage...
php artisan storage:link
if errorlevel 1 echo [AVISO] storage:link ya existe o no es necesario.

echo [6/7] Verificando rutas...
php artisan route:list
if errorlevel 1 goto error

echo [7/7] Listo.
echo.
echo CUENTAS DE DEMOSTRACION:
echo Admin:       admin@entradasperu.test / Admin12345
echo Organizador: organizador@entradasperu.test / Organizador123
echo Cliente:     cliente@entradasperu.test / Cliente12345
echo.
echo IMPORTANTE: XAMPP solo necesita Apache + MySQL. Laravel se ejecuta con php artisan serve.
echo.
echo Iniciando servidor...
php artisan serve
exit /b 0

:error
echo.
echo [ERROR] Revisa el mensaje anterior.
pause
exit /b 1
