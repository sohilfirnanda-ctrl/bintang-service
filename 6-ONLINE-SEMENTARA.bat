@echo off
title Online Sementara - Bintang Service
if not exist "%~dp0backend\laravel\vendor\autoload.php" (
  echo Aplikasi belum siap. Klik 1-SETUP.bat terlebih dahulu.
  pause
  exit /b
)
echo ==================================================
echo   BUKA APLIKASI LEWAT INTERNET - SEMENTARA
echo ==================================================
where cloudflared >nul 2>nul
if errorlevel 1 (
  echo Program cloudflared belum terpasang. Buka CMD lalu jalankan:
  echo   winget install --id Cloudflare.cloudflared
  echo Setelah selesai, klik file ini lagi.
  pause
  exit /b
)
cd /d "%~dp0backend\laravel"
call php artisan bengkel:periksa-online
if errorlevel 1 (
  pause
  exit /b
)
curl -s -o nul --max-time 5 http://localhost:8000/api/ping
if errorlevel 1 (
  echo Aplikasi belum berjalan. Klik 2-JALANKAN-APLIKASI.bat dulu, lalu klik file ini lagi.
  pause
  exit /b
)
echo.
echo Cari alamat berakhiran .trycloudflare.com di bawah ini.
echo Buka alamat itu di HP mana pun, atau isikan di aplikasi Android.
echo Alamat berganti setiap kali file ini dijalankan. Tutup jendela ini = offline.
echo.
cloudflared tunnel --url http://localhost:8000
pause
