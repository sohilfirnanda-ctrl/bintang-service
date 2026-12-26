@echo off
title Setup Flutter - Bintang Service
cd /d "%~dp0"
echo Versi Flutter (opsional) - butuh Flutter SDK terpasang.
where flutter >nul 2>nul
if errorlevel 1 goto noflutter

call flutter create --org com.bintangservice --project-name bintang_service --platforms android,web .
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0patch_android.ps1"
call flutter pub get
echo.
echo SELESAI. Jalankan JALANKAN-FLUTTER.bat - pastikan 2-JALANKAN-APLIKASI.bat juga sedang jalan.
pause
exit /b

:noflutter
echo Flutter tidak ditemukan. Install Flutter dulu, atau pakai versi web: 2-JALANKAN-APLIKASI.bat
pause
exit /b
