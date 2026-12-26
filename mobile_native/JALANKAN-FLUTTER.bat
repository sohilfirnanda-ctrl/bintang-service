@echo off
title Bintang Service - Flutter
cd /d "%~dp0"
echo   [1] Chrome
echo   [2] HP Android - colok USB, aktifkan USB debugging
echo   [3] Build APK
set /p pilih=Pilih 1, 2, atau 3:
if "%pilih%"=="2" goto hp
if "%pilih%"=="3" goto apk
call flutter run -d chrome --web-port 5000
pause
exit /b
:hp
echo Di aplikasi buka "Pengaturan Server" lalu isi http://IP-LAPTOP:8000/api
call flutter run
pause
exit /b
:apk
call flutter build apk --release
echo APK ada di: build\app\outputs\flutter-apk\app-release.apk
pause
exit /b
