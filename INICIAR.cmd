@echo off
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0INICIAR.ps1"
if errorlevel 1 (
  echo.
  echo A inicializacao nao foi concluida. Consulte a saida e .artifacts\logs.
  pause
  exit /b 1
)
pause
