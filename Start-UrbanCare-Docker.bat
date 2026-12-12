@echo off
setlocal EnableExtensions DisableDelayedExpansion
set "ACTION=%~1"
if not defined ACTION set "ACTION=start"

where powershell.exe >nul 2>&1
if errorlevel 1 (
    echo ERROR: Windows PowerShell is required. See README.md.
    exit /b 1
)

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0deploy\local\Run.ps1" -Action "%ACTION%"
set "RESULT=%ERRORLEVEL%"
if not "%RESULT%"=="0" if "%~1"=="" pause
exit /b %RESULT%
