@echo off
title Aplikasi Android - Bintang Service
cd /d "%~dp0"
echo ==================================================
echo   Pastikan 2-JALANKAN-APLIKASI.bat di laptop sudah jalan.
echo ==================================================
echo   [1] Jalankan di HP Android (colok USB, aktifkan USB debugging)
echo   [2] Buat file APK untuk di-install di HP
echo.
set /p pilih=Pilih 1 atau 2: 
if "%pilih%"=="2" goto apk
call flutter run
pause
exit /b

:apk
call flutter build apk --release
echo.
echo File APK: build\app\outputs\flutter-apk\app-release.apk
echo Kirim file ini ke HP lewat WhatsApp/kabel, lalu install.
pause
exit /b
