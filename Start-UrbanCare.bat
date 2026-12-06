@echo off
setlocal
title UrbanCare Starter
set "PROJECT_DIR=%~dp0"
pushd "%PROJECT_DIR%"

echo.
echo  UrbanCare - Local Development Starter
echo  -------------------------------------

where php >nul 2>nul
if errorlevel 1 goto :missing_php

where npm >nul 2>nul
if errorlevel 1 goto :missing_npm

if not exist ".env" goto :missing_env
if not exist "vendor\autoload.php" goto :missing_composer
if not exist "node_modules\vite\bin\vite.js" goto :missing_node_modules

echo Starting Laravel at http://127.0.0.1:8000 ...
start "UrbanCare - Laravel" /D "%PROJECT_DIR%" cmd.exe /k php artisan serve --host=127.0.0.1 --port=8000

echo Starting Vite for live CSS and JavaScript updates ...
start "UrbanCare - Vite" /D "%PROJECT_DIR%" cmd.exe /k npm run dev -- --host 127.0.0.1

echo Starting the queue worker for notifications and email jobs ...
start "UrbanCare - Queue" /D "%PROJECT_DIR%" cmd.exe /k php artisan queue:work

echo Waiting for Laravel to start...
powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$target='http://127.0.0.1:8000'; $ready=$false; for($i=0; $i -lt 25; $i++){ $client=$null; try{ $client=New-Object System.Net.Sockets.TcpClient; $client.Connect('127.0.0.1',8000); $ready=$true; break } catch{ Start-Sleep -Seconds 1 } finally{ if($client){$client.Dispose()} } }; if(-not $ready){Write-Host 'Laravel is still starting; opening the address anyway.'}; Start-Process $target"

echo.
echo UrbanCare is ready. Keep all three service windows open while you work.
echo Close those three windows when you want to stop the app.
echo If the app reports a database connection error, start MySQL in XAMPP and refresh.
echo.
timeout /t 6 /nobreak >nul
popd
exit /b 0

:missing_php
echo ERROR: PHP was not found. Install PHP 8.2 or newer and add it to PATH.
goto :setup_error

:missing_npm
echo ERROR: npm was not found. Install Node.js and ensure npm is available in PATH.
goto :setup_error

:missing_env
echo ERROR: .env is missing. Copy .env.example to .env, then run php artisan key:generate.
goto :setup_error

:missing_composer
echo ERROR: PHP dependencies are missing. Run composer install in this project folder.
goto :setup_error

:missing_node_modules
echo ERROR: JavaScript dependencies are missing. Run npm install in this project folder.
goto :setup_error

:setup_error
echo.
pause
popd
exit /b 1
