@echo off
title Uji Otomatis - Bintang Service
if not exist "%~dp0backend\laravel\vendor\phpunit\phpunit\phpunit" (
  echo Laravel belum siap. Klik 1-SETUP.bat terlebih dahulu.
  pause
  exit /b
)
cd /d "%~dp0backend\laravel"
echo ==================================================
echo   UJI OTOMATIS BINTANG SERVICE
echo   Memakai database sementara, data aplikasi tidak berubah
echo ==================================================
php artisan config:clear >nul 2>nul
php vendor\phpunit\phpunit\phpunit --testsuite=Feature --testdox --colors=always
echo.
echo Baris terakhir harus bertuliskan OK.
pause
