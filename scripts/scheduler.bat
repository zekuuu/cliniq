@echo off
rem CLINIQ scheduler task (ADR-103). Double-click, choose 1, 2 or 3, and accept the Windows
rem administrator prompt. It runs scripts\scheduler.ps1, the same script as "npm run scheduler:...".
rem It can also be given the choice directly: scheduler.bat install ^| status ^| remove
setlocal
set "CHOICE_CMD=%~1"
if not "%CHOICE_CMD%"=="" goto elevate

echo CLINIQ scheduler task
echo   1  Install or update it
echo   2  Show its status
echo   3  Remove it
choice /c 123 /n /m "Choose 1, 2 or 3: "
if errorlevel 3 (set "CHOICE_CMD=remove") else if errorlevel 2 (set "CHOICE_CMD=status") else (set "CHOICE_CMD=install")

:elevate
rem Install and remove need administrator rights; ask Windows once (the normal UAC prompt).
net session >nul 2>&1
if errorlevel 1 (
    powershell -NoProfile -Command "Start-Process -FilePath '%~f0' -ArgumentList '%CHOICE_CMD%' -Verb RunAs"
    exit /b
)

powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scheduler.ps1" %CHOICE_CMD%
echo.
pause
