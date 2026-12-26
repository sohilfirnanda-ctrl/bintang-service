@echo off
title Reset Data - Bintang Service
if not exist "%~dp0backend\laravel\vendor\autoload.php" (
  echo Aplikasi belum siap. Klik 1-SETUP.bat terlebih dahulu.
  pause
  exit /b
)
cd /d "%~dp0backend\laravel"
echo ==================================================
echo   RESET DATA BINTANG SERVICE
echo   Data sekarang dicadangkan otomatis sebelum dihapus.
echo   Tutup dulu jendela 2-JALANKAN-APLIKASI.
echo ==================================================
echo   [1] Kembali ke data contoh - untuk latihan dan demo
echo   [2] Mulai dari kosong - untuk dipakai di bengkel
echo   [3] Batal
echo.
set "pilih="
set /p pilih=Pilih 1, 2, atau 3: 
if "%pilih%"=="1" call php artisan bengkel:reset contoh
if "%pilih%"=="2" call php artisan bengkel:reset kosong
echo.
pause
