@echo off
title Bintang Service - JANGAN DITUTUP selama aplikasi dipakai
if not exist "%~dp0backend\src\routes\api.php" (
  echo ZIP BELUM DIEKSTRAK!
  echo Tutup jendela ini. Klik kanan file Bintang-Service.zip lalu pilih "Extract All...",
  echo kemudian buka folder hasil ekstrak dan klik file .bat dari sana.
  pause
  exit /b
)
if not exist "%~dp0backend\laravel\vendor\autoload.php" (
  echo Belum di-setup. Menjalankan 1-SETUP.bat terlebih dahulu...
  call "%~dp0\1-SETUP.bat"
)
if not exist "%~dp0backend\laravel\vendor\autoload.php" exit /b
cd /d "%~dp0backend\laravel"
curl -s -o nul --max-time 3 http://localhost:8000/api/ping
if not errorlevel 1 goto sudahjalan
call php artisan bengkel:cadangkan --harian
echo ==================================================
echo   BINTANG SERVICE BERJALAN
echo.
echo   Di laptop ini : http://localhost:8000
echo.
echo   Untuk aplikasi Android / HP (harus satu WiFi),
echo   isi alamat server dengan IP laptop berikut:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /i "IPv4"') do echo        %%a
echo.
echo   Jika muncul jendela Windows Firewall, klik "Allow access".
echo   Biarkan jendela ini terbuka. Tutup = aplikasi berhenti.
echo ==================================================
start "" cmd /c "timeout /t 3 >nul & start http://localhost:8000"
php artisan serve --host=0.0.0.0 --port=8000
pause
exit /b

:sudahjalan
echo.
echo Aplikasi sudah berjalan di jendela lain.
echo Kalau itu versi lama, tutup dulu jendelanya lalu klik file ini lagi.
start http://localhost:8000
pause
exit /b
