@echo off
cd /d "%~dp0.."

echo === Subiendo carpeta ejer a GitHub (DAW) ===
echo.

git rev-parse --is-inside-work-tree >nul 2>nul
if errorlevel 1 (
    echo ERROR: esta carpeta no es un repositorio Git.
    pause
    exit /b 1
)

for /f "usebackq delims=" %%D in (powershell -NoProfile -Command "Get-Date -Format 'dd/MM/yyyy HH:mm:ss'") do set "FECHA=%%D"

echo Anadiendo cambios...
git add -A

echo.
set "COMMIT_MSG="
set /p COMMIT_MSG="Mensaje del commit (Enter = fecha y hora): "
if not defined COMMIT_MSG set "COMMIT_MSG=%FECHA%"

echo.
git diff --cached --quiet
if %ERRORLEVEL%==0 (
    echo No hay cambios para subir.
    pause
    exit /b 0
)

git commit -m "%COMMIT_MSG%"
if errorlevel 1 goto :fallo

echo.
echo Subiendo a daw/main...
git push daw main
if errorlevel 1 goto :fallo

echo.
echo Listo: subido a https://github.com/librosinformatica12-sudo/DAW
pause
exit /b 0

:fallo
echo.
echo ERROR. Revisa el mensaje de arriba.
pause
exit /b 1
