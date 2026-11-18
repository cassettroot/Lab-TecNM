@echo off
title LabKeep - ITMA II (Servidor Laravel)
cd /d "%~dp0"

echo =============================================================
echo   Iniciando LabKeep en Laravel - Laboratorio ITMA II
echo =============================================================

set "PHP_BIN="
if exist ".php\php.exe" (
    set "PHP_BIN=.php\php.exe"
) else (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        set "PHP_BIN=php"
    )
)

if "%PHP_BIN%"=="" (
    echo [ERROR] No se encontro PHP 8.2+ en el equipo ni en .php\php.exe.
    echo Descargando PHP portable en .php\...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "New-Item -ItemType Directory -Force -Path '.php' | Out-Null; Invoke-WebRequest -Uri 'https://downloads.php.net/~windows/releases/archives/php-8.3.14-nts-Win32-vs16-x64.zip' -OutFile '.php\php.zip'; Expand-Archive -Path '.php\php.zip' -DestinationPath '.php' -Force; Remove-Item '.php\php.zip' -Force; Copy-Item '.php\php.ini-development' '.php\php.ini' -Force; $ini = (Get-Content '.php\php.ini' -Raw) -replace ';extension_dir = \"ext\"','extension_dir = \"ext\"' -replace ';extension=pdo_sqlite','extension=pdo_sqlite' -replace ';extension=sqlite3','extension=sqlite3' -replace ';extension=mbstring','extension=mbstring' -replace ';extension=openssl','extension=openssl' -replace ';extension=fileinfo','extension=fileinfo' -replace ';extension=zip','extension=zip' -replace ';extension=gd','extension=gd'; Set-Content '.php\php.ini' $ini -Encoding ASCII"
    if exist ".php\php.exe" (
        set "PHP_BIN=.php\php.exe"
    ) else (
        echo No se pudo descargar PHP automaticamente. Instala PHP 8.2+ o Laravel Herd.
        pause
        exit /b 1
    )
)

start "" http://127.0.0.1:5000/
"%PHP_BIN%" laravel-app\artisan serve --host=0.0.0.0 --port=5000
pause
