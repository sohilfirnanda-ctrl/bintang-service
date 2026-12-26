@echo off
title Pulihkan Data - Bintang Service
if not exist "%~dp0backend\laravel\vendor\autoload.php" (
  echo Aplikasi belum siap. Klik 1-SETUP.bat terlebih dahulu.
  pause
  exit /b
)
cd /d "%~dp0backend\laravel"
if "%~1"=="" (
  echo Cara memakai: seret file cadangan .zip ke atas file 5-PULIHKAN-DATA.bat ini.
  echo Cadangan otomatis ada di folder:
  echo   backend\laravel\storage\app\private\cadangan
  pause
  exit /b
)
echo ==================================================
echo   PULIHKAN DATA
echo   Semua data sekarang diganti dengan isi file:
echo   %~nx1
echo   Tutup dulu jendela 2-JALANKAN-APLIKASI.
echo ==================================================
set "yakin="
set /p yakin=Ketik YA untuk melanjutkan: 
if /i not "%yakin%"=="YA" exit /b
call php artisan bengkel:pulihkan "%~1"
echo.
pause
