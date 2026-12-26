@echo off
title Setup Aplikasi Android - Bintang Service
cd /d "%~dp0"
echo ==================================================
echo   SETUP APLIKASI ANDROID BINTANG SERVICE (FLUTTER)
echo ==================================================
where flutter >nul 2>nul
if errorlevel 1 goto noflutter

echo [1/3] Membuat folder android...
call flutter create --org com.bintangservice --project-name bintang_service --platforms android .
if errorlevel 1 goto gagal
echo.
echo [2/3] Download package...
call flutter pub get
if errorlevel 1 goto gagal
echo.
echo [3/3] Memasang izin internet, nama, dan ikon logo...
call dart run tool/siapkan_android.dart
if errorlevel 1 goto gagal
echo.
echo SELESAI. Lanjut klik JALANKAN-FLUTTER.bat
pause
exit /b

:noflutter
echo Flutter tidak ditemukan. Cek dengan perintah: flutter doctor
pause
exit /b

:gagal
echo Gagal download package. Cek koneksi internet lalu ulangi.
pause
exit /b
