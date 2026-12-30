@echo off
setlocal
cd /d "%~dp0"
title PokeVault

where php >nul 2>nul || for /d %%D in ("C:\laragon\bin\php\php-8*") do if exist "%%~D\php.exe" set "PATH=%%~D;%PATH%"
where php >nul 2>nul || if exist "C:\xampp\php\php.exe" set "PATH=%PATH%;C:\xampp\php"

if not exist vendor\autoload.php goto :setup
if not exist public\build\manifest.json goto :setup
if not exist .env copy .env.example .env >nul
goto :run

:setup
echo Pertama kali dijalankan, setup dulu sebentar.
call "%~dp0setup.bat" nopause || goto :fail

:run
php artisan app:setup || goto :fail
echo Buka http://127.0.0.1:8000  (login demo: alex@pokevault.test / password)
echo Tutup jendela ini atau tekan Ctrl+C untuk berhenti.
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
exit /b 0

:fail
echo.
pause
exit /b 1
