@echo off
setlocal
cd /d "%~dp0"
title PokeVault setup

call :find_php || goto :no_php
call :find_composer || goto :no_composer
where npm >nul 2>nul || for /d %%D in ("C:\laragon\bin\nodejs\node-v*") do set "PATH=%%~D;%PATH%"

echo [1/4] Memasang paket PHP (Laravel 12, laravel/ui)...
call %COMPOSER_CMD% install --no-interaction || goto :error
if not exist .env copy .env.example .env >nul

echo [2/4] Menyiapkan database MySQL...
php artisan app:setup || goto :error

echo [3/4] Memasang paket tampilan (Bootstrap, Sass, Vite)...
call npm install --no-fund --no-audit || goto :error

echo [4/4] Membuat file CSS dan JS...
call npm run build || goto :error

echo.
echo Selesai. Jalankan start.bat untuk membuka PokeVault.
echo Login demo: alex@pokevault.test / password
if not "%~1"=="nopause" pause
exit /b 0

:find_php
where php >nul 2>nul && exit /b 0
for /d %%D in ("C:\laragon\bin\php\php-8*") do if exist "%%~D\php.exe" set "PATH=%%~D;%PATH%"
if exist "C:\xampp\php\php.exe" set "PATH=%PATH%;C:\xampp\php"
where php >nul 2>nul
exit /b %errorlevel%

:find_composer
set "COMPOSER_CMD=composer"
where composer >nul 2>nul && exit /b 0
if not exist "C:\laragon\bin\composer\composer.phar" exit /b 1
set COMPOSER_CMD=php "C:\laragon\bin\composer\composer.phar"
exit /b 0

:no_php
echo PHP tidak ditemukan. Install Laragon (https://laragon.org) atau XAMPP dengan PHP 8.2 ke atas.
goto :fail
:no_composer
echo Composer tidak ditemukan. Install dari https://getcomposer.org
goto :fail
:error
echo.
echo Setup berhenti karena ada langkah yang gagal. Baca pesan di atas.
:fail
if not "%~1"=="nopause" pause
exit /b 1
