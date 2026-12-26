@echo off
title Setup Bintang Service
if not exist "%~dp0backend\src\routes\api.php" (
  echo ZIP BELUM DIEKSTRAK!
  echo Tutup jendela ini. Klik kanan file Bintang-Service.zip lalu pilih "Extract All...",
  echo kemudian buka folder hasil ekstrak dan klik file .bat dari sana.
  pause
  exit /b
)
cd /d "%~dp0backend"
echo ==================================================
echo   SETUP BINTANG SERVICE - Laravel + SQLite
echo   Tidak perlu XAMPP / MySQL
echo ==================================================
echo.

where php >nul 2>nul
if errorlevel 1 goto nophp
where composer >nul 2>nul
if errorlevel 1 goto nocomposer

php -r "exit(PHP_VERSION_ID < 80300 ? 1 : 0);"
if errorlevel 1 goto phplama

echo [1/4] Memeriksa ekstensi PHP...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0backend\aktifkan_ekstensi.ps1"
php -m | findstr /i "pdo_sqlite" >nul
if errorlevel 1 goto nosqlite
php -m | findstr /i "mbstring" >nul
if errorlevel 1 goto nosqlite

if exist "laravel\vendor\autoload.php" goto salin
if exist "laravel" (
  echo Folder Laravel sebelumnya tidak lengkap, dihapus lalu download ulang...
  rmdir /s /q "laravel"
)
echo.
echo [2/4] Download Laravel 13 - butuh internet, bisa 5-15 menit, jangan ditutup...
call composer create-project laravel/laravel laravel "13.*" --prefer-dist --no-interaction
if not exist "laravel\vendor\autoload.php" goto gagaldownload
del "laravel\.env" >nul 2>nul

:salin
echo.
echo [3/4] Menyalin kode Bintang Service ke folder Laravel...
xcopy /E /Y /I /Q "src" "laravel" >nul
cd laravel
if not exist ".env" copy ".env.example" ".env" >nul
if not exist "database\database.sqlite" type nul > "database\database.sqlite"
findstr /b /c:"APP_KEY=base64" ".env" >nul || call php artisan key:generate --force
call php artisan optimize:clear >nul 2>nul

echo.
echo [4/4] Menyiapkan database - data yang sudah ada tidak dihapus...
call php artisan bengkel:siapkan
if errorlevel 1 goto gagaldb

echo.
echo ==================================================
echo   SELESAI! Lanjut klik 2-JALANKAN-APLIKASI.bat
echo   Akun admin     : admin@bintang.com / password
echo   Akun mekanik   : rahmat@bintang.com / password
echo   Akun pelanggan : budi@gmail.com / password
echo ==================================================
pause
exit /b

:nophp
echo PHP tidak ditemukan. Install PHP 8.3 atau lebih baru, lalu tambahkan ke PATH.
pause
exit /b

:phplama
echo Versi PHP di laptop ini terlalu lama. Aplikasi butuh PHP 8.3 atau lebih baru.
php -v
pause
exit /b

:nocomposer
echo Composer tidak ditemukan. Install dulu dari https://getcomposer.org
pause
exit /b

:nosqlite
echo.
echo Ekstensi PHP belum aktif walaupun sudah dicoba otomatis.
echo Lokasi php.ini kamu:
php --ini
echo Buka php.ini itu dengan Notepad, hapus tanda ; di depan baris
echo extension=pdo_sqlite, extension=sqlite3, extension=mbstring, extension=fileinfo, extension=zip
echo lalu simpan dan jalankan file ini lagi.
pause
exit /b

:gagaldownload
echo.
echo Gagal download Laravel. Cek koneksi internet lalu klik 1-SETUP.bat lagi.
pause
exit /b

:gagaldb
echo.
echo Gagal menyiapkan database. Pesan errornya ada di atas.
echo Tutup jendela aplikasi yang masih berjalan, lalu klik 1-SETUP.bat lagi.
echo JANGAN menghapus folder backend\laravel, data bengkel tersimpan di sana.
pause
exit /b
