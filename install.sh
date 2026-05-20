#!/bin/bash

# ============================================================
# ChivoQuiz — Script de Instalación Rápida
# install.sh
# ============================================================

echo "🎮 ChivoQuiz — Instalación Rápida"
echo "=================================="
echo ""

# Verificar si MySQL está disponible
if ! command -v mysql &> /dev/null; then
    echo "❌ ERROR: mysql no está instalado"
    exit 1
fi

echo "📝 Cargando datos de base de datos..."

# Obtener credenciales del usuario
read -p "📊 Usuario de BD (default: inuedusv_quizz): " DB_USER
DB_USER=${DB_USER:-inuedusv_quizz}

read -sp "🔐 Contraseña de BD: " DB_PASS
echo ""

read -p "📂 Nombre de BD (default: inuedusv_quizz): " DB_NAME
DB_NAME=${DB_NAME:-inuedusv_quizz}

# Ejecutar migraciones
echo ""
echo "⏳ Ejecutando migraciones..."

mysql -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < migrations/add-users-tables.sql

if [ $? -eq 0 ]; then
    echo "✅ Migraciones completadas"
else
    echo "❌ Error al ejecutar migraciones"
    exit 1
fi

# Crear archivo .env si no existe
if [ ! -f .env ]; then
    echo ""
    echo "📝 Creando archivo .env..."
    cp .env.example .env
    
    echo ""
    echo "⚠️  IMPORTANTE: Edita el archivo .env y agrega tus credenciales de Google:"
    echo "   - GOOGLE_CLIENT_ID"
    echo "   - GOOGLE_CLIENT_SECRET"
    echo ""
    echo "   Obtén tus credenciales en:"
    echo "   https://console.cloud.google.com/"
else
    echo "ℹ️  Archivo .env ya existe"
fi

echo ""
echo "✅ Instalación completada!"
echo ""
echo "🚀 Próximos pasos:"
echo "   1. Edita .env con tus credenciales de Google"
echo "   2. Abre http://localhost/ en tu navegador"
echo "   3. ¡Disfruta de ChivoQuiz!"
