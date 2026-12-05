@echo off
title Keuangan Pribadi - Server
cd /d "%~dp0"

REM Nyalakan MySQL XAMPP bila belum berjalan
tasklist /FI "IMAGENAME eq mysqld.exe" | find /i "mysqld.exe" >nul
if errorlevel 1 (
    echo Menyalakan MySQL XAMPP...
    start "MySQL XAMPP" /min "C:\xampp\mysql_start.bat"
    timeout /t 5 /nobreak >nul
)

echo Membuka aplikasi di browser...
start "" http://127.0.0.1:8002

echo.
echo ============================================================
echo   Aplikasi berjalan di http://127.0.0.1:8002
echo   JANGAN TUTUP jendela ini selama memakai aplikasi.
echo   Tutup jendela ini untuk mematikan server.
echo ============================================================
echo.
php artisan serve --port=8002
