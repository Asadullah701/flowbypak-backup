@echo off
title PakFlow Web Studio Launcher
cd /d "%~dp0"

if not exist "node_modules\playwright-core" (
  echo [PakFlow Studio] Installing playwright-core (uses your existing Chrome, no 300MB download)...
  call npm install --no-audit --no-fund
  if errorlevel 1 (
    echo [ERROR] npm install failed. Make sure Node.js is installed.
    pause
    exit /b 1
  )
)

echo.
echo [1/2] Starting PakFlow Web Studio Server on http://localhost:3050 ...
start "PakFlow Studio Server (Port 3050)" cmd /k "cd /d "%~dp0" && node server.js"

timeout /t 2 /nobreak >nul

echo [2/2] Starting Real Chrome Flow Ultra Worker...
start "PakFlow Chrome Flow Worker" cmd /k "cd /d "%~dp0" && set HEADLESS=false && node worker.js"

echo.
echo ====================================================================
echo  PakFlow Web Studio is running!
echo  Open in any browser: http://localhost:3050
echo  (Tip: Live flowbypak.com files are 100%% untouched.)
echo ====================================================================
echo.
pause
