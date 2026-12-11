@echo off
setlocal EnableExtensions
title BharatPulse - Local Server
cd /d "%~dp0"

echo.
echo  ============================================
echo    BharatPulse - India. In focus.
echo    Local development server
echo  ============================================
echo.

if not exist "public\index.php" goto :missing_files
if not exist "public\router.php" goto :missing_files
if not exist "app\bootstrap.php" goto :missing_files

set "NO_BROWSER="
if /I "%~1"=="--no-browser" set "NO_BROWSER=1"

rem ---------------------------------------------------------------
rem  Find PHP
rem ---------------------------------------------------------------
set "PHP_EXE="
set "PHP_ARGS="

where php >nul 2>nul
if not errorlevel 1 (
    set "PHP_EXE=php"
    goto :php_found
)

if exist "%~dp0php\php.exe" (
    set "PHP_EXE=%~dp0php\php.exe"
    if exist "%~dp0php\php.ini" set "PHP_ARGS=-c ""%~dp0php\php.ini"""
    goto :php_found
)

if exist "%ProgramFiles%\php\php.exe" (
    set "PHP_EXE=%ProgramFiles%\php\php.exe"
    goto :php_found
)

if exist "C:\php\php.exe" (
    set "PHP_EXE=C:\php\php.exe"
    goto :php_found
)

if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
    goto :php_found
)

if exist "%LOCALAPPDATA%\Temp\opencode\php\php.exe" (
    set "PHP_EXE=%LOCALAPPDATA%\Temp\opencode\php\php.exe"
    if exist "%LOCALAPPDATA%\Temp\opencode\php\bharatpulse.ini" set "PHP_ARGS=-c ""%LOCALAPPDATA%\Temp\opencode\php\bharatpulse.ini"""
    goto :php_found
)

echo  PHP was not found.
echo.
echo  Install PHP 8.2+ and add it to PATH, or install XAMPP.
echo  You can also put a portable PHP build in:
echo      %~dp0php\php.exe
echo.
pause
exit /b 1

:php_found
rem ---------------------------------------------------------------
rem  Create a local .env on first run
rem ---------------------------------------------------------------
if not exist ".env" (
    echo  Creating a local .env file...
    > ".env" echo APP_NAME="BharatPulse"
    >> ".env" echo APP_ENV=local
    >> ".env" echo APP_DEBUG=true
    >> ".env" echo APP_URL="http://127.0.0.1:8080"
    >> ".env" echo APP_TIMEZONE="Asia/Kolkata"
    >> ".env" echo.
    >> ".env" echo DB_CONNECTION=sqlite
    >> ".env" echo DB_DATABASE=storage/bharatpulse.sqlite
    >> ".env" echo.
    >> ".env" echo UPLOAD_MAX_MB=300
    >> ".env" echo CHUNK_SIZE_MB=2
    >> ".env" echo.
    >> ".env" echo SESSION_SECURE=false
    >> ".env" echo SESSION_LIFETIME_MINUTES=120
    >> ".env" echo LOGIN_MAX_ATTEMPTS=5
    >> ".env" echo LOGIN_WINDOW_MINUTES=15
    echo  Created .env for local development.
    echo.
)

findstr /C:"your-domain.example" ".env" >nul 2>nul
if not errorlevel 1 (
    echo  WARNING: .env still uses the example domain.
    echo  For local use, set:
    echo      APP_URL="http://127.0.0.1:8080"
    echo.
)

rem ---------------------------------------------------------------
rem  Check whether the port is already in use
rem ---------------------------------------------------------------
netstat -ano | findstr /C:":8080" | findstr /C:"LISTENING" >nul 2>nul
if not errorlevel 1 (
    echo  Port 8080 is already in use.
    echo  If BharatPulse is already running, open:
    echo      http://127.0.0.1:8080/
    echo.
    if not defined NO_BROWSER start "" "http://127.0.0.1:8080/"
    pause
    exit /b 0
)

echo  PHP:   %PHP_EXE%
echo  Site:  http://127.0.0.1:8080/
echo  Admin: http://127.0.0.1:8080/admin/login
echo.
echo  Press Ctrl+C to stop the server.
echo  --------------------------------------------
echo.

if not defined NO_BROWSER (
    start "" /b powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process 'http://127.0.0.1:8080/'"
)

"%PHP_EXE%" %PHP_ARGS% -S 127.0.0.1:8080 -t public public/router.php

echo.
echo  The server stopped.
pause
exit /b 0

:missing_files
echo  This file must be run from the BharatPulse project folder.
echo  Expected files:
echo      public\index.php
echo      public\router.php
echo      app\bootstrap.php
echo.
pause
exit /b 1
