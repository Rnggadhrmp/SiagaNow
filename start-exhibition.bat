@echo off
setlocal
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\exhibition\start.ps1"
if errorlevel 1 echo Server belum siap. Periksa pesan di atas.
pause
