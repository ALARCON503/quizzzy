@echo off
REM ============================================================
REM ChivoQuiz — Script de Instalación Rápida (Windows)
REM install.bat
REM ============================================================

echo.
echo 🎮 ChivoQuiz - Instalacion Rapida
echo ==================================
echo.

REM Verificar si mysql.exe está disponible
where mysql >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ❌ ERROR: mysql no esta en el PATH
    echo.
    echo Por favor asegúrate que XAMPP está instalado y 
    echo MySQL está en el PATH de sistema.
    pause
    exit /b 1
)

echo 📝 Configuracion de Base de Datos
echo ==================================
echo.

set DB_USER=inuedusv_quizz
set DB_PASS=USULUTAN2026
set DB_NAME=inuedusv_quizz

echo Usuario: %DB_USER%
echo Base de Datos: %DB_NAME%
echo.

echo ⏳ Ejecutando migraciones...
echo.

mysql -u %DB_USER% -p%DB_PASS% %DB_NAME% < migrations\add-users-tables.sql

if %ERRORLEVEL% NEQ 0 (
    echo.
    echo ❌ Error al ejecutar migraciones
    echo.
    echo Verifica que:
    echo   - MySQL esta corriendo (XAMPP)
    echo   - Las credenciales son correctas
    echo   - La base de datos existe
    pause
    exit /b 1
)

echo.
echo ✅ Migraciones completadas!
echo.

REM Crear archivo .env si no existe
if not exist .env (
    echo 📝 Creando archivo .env...
    copy .env.example .env
    
    echo.
    echo ⚠️  IMPORTANTE - EDITA EL ARCHIVO .env:
    echo   Abre el archivo .env y reemplaza:
    echo   - GOOGLE_CLIENT_ID=TU_CLIENT_ID
    echo   - GOOGLE_CLIENT_SECRET=TU_CLIENT_SECRET
    echo.
    echo   Obtén tus credenciales en:
    echo   https://console.cloud.google.com/
) else (
    echo ℹ️  El archivo .env ya existe
)

echo.
echo ✅ Instalacion completada!
echo.
echo 🚀 Proximos pasos:
echo   1. Edita el archivo .env con tus credenciales de Google
echo   2. Abre http://localhost/ en tu navegador
echo   3. ¡Disfruta de ChivoQuiz!
echo.

pause
