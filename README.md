# 🎮 ChivoQuiz — Sistema de Quiz Online

Sistema de quiz interactivo tipo Kahoot con autenticación mediante Google OAuth.

## ⚙️ Instalación y Configuración

### 1. **Descargar/Clonar el proyecto**

```bash
cd /xampp/htdocs/public_html
```

### 2. **Configurar Base de Datos**

```bash
# Importar el archivo SQL de configuración
mysql -u inuedusv_quizz -p inuedusv_quizz < inuedusv_quizz.sql

# Ejecutar las migraciones para crear tablas de usuarios
mysql -u inuedusv_quizz -p inuedusv_quizz < migrations/add-users-tables.sql
```

### 3. **Configurar Google OAuth**

#### a) Crear proyecto en Google Cloud Console

1. Ve a [Google Cloud Console](https://console.cloud.google.com/)
2. Crea un nuevo proyecto
3. Ve a "Credenciales" → "Crear credenciales" → "ID de cliente OAuth"
4. Selecciona "Aplicación web"
5. Agrega URIs autorizados:
   - `http://localhost/auth/google-callback.php` (desarrollo)
   - `https://tusitio.com/auth/google-callback.php` (producción)

#### b) Copiar credenciales

1. Copia el `Client ID` y `Client Secret`
2. Crea un archivo `.env` en la raíz del proyecto:

```bash
cp .env.example .env
```

3. Edita `.env` y agrega:

```env
GOOGLE_CLIENT_ID=tu_client_id_aqui
GOOGLE_CLIENT_SECRET=tu_client_secret_aqui
APP_ENV=local
```

### 4. **Crear archivo .env en la raíz**

```bash
# O usa este comando para generarlo rápidamente
cat > .env << 'EOF'
APP_ENV=local
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=inuedusv_quizz
DB_USERNAME=inuedusv_quizz
DB_PASSWORD=USULUTAN2026
GOOGLE_CLIENT_ID=YOUR_GOOGLE_CLIENT_ID_HERE
GOOGLE_CLIENT_SECRET=YOUR_GOOGLE_CLIENT_SECRET_HERE
APP_URL=http://localhost/
EOF
```

### 5. **Verificar permisos**

```bash
chmod 755 /xampp/htdocs/public_html
chmod 755 /xampp/htdocs/public_html/auth
chmod 755 /xampp/htdocs/public_html/api
chmod 755 /xampp/htdocs/public_html/player
chmod 755 /xampp/htdocs/public_html/anfitrion
```

## 🚀 Uso

### Acceder a la aplicación

1. Abre tu navegador en `http://localhost/`
2. Haz clic en "Continuar con Google"
3. Autoriza la aplicación
4. ¡Listo! Serás redirigido al dashboard

### Estructura de archivos

```
/
├── index.php                    # Página de login (Google OAuth)
├── game.php                     # Dashboard de quizzes
├── config.php                   # Configuración de BD
├── .env                         # Variables de entorno (crear)
├── .env.example                 # Plantilla de .env
├── inuedusv_quizz.sql          # Dump de base de datos
├── auth/
│   ├── google-callback.php      # Callback de Google OAuth
│   └── logout.php               # Destruir sesión
├── api/
│   ├── quizzes.php              # Obtener lista de quizzes
│   ├── quiz-detail.php          # Obtener quiz con preguntas
│   └── submit-answers.php       # Enviar respuestas
├── player/
│   └── quiz.php                 # Pantalla de juego (crear)
├── anfitrion/
│   └── dashboard.php            # Dashboard de host (crear)
├── assets/
│   ├── img/                     # Imágenes
│   ├── css/                     # Estilos
│   └── js/                      # JavaScript
└── migrations/
    └── add-users-tables.sql     # Migraciones SQL
```

## 🔑 Tablas de Base de Datos

### Usuarios
```sql
users (id, google_id, email, name, avatar_url, ...)
```

### Sesiones
```sql
game_sessions (id, quiz_id, host_id, game_code, status, ...)
game_participants (id, game_session_id, user_id, score, ...)
game_questions (id, game_session_id, question_id, ...)
player_responses (id, game_question_id, participant_id, answer_option_id, ...)
```

## 📝 API Endpoints

### Autenticación
- `GET /` — Página de login
- `GET /auth/google-callback.php?code=...` — Callback de Google
- `GET /auth/logout.php` — Cerrar sesión

### Quizzes
- `GET /api/quizzes.php` — Listar todos los quizzes
- `GET /api/quiz-detail.php?id=123` — Obtener quiz con preguntas
- `POST /api/submit-answers.php` — Enviar respuesta

### Juego
- `GET /game.php` — Dashboard
- `GET /player/quiz.php?id=123` — Jugar quiz
- `GET /anfitrion/dashboard.php` — Host/crear quiz

## 🛡️ Seguridad

- ✅ Google OAuth (sin contraseñas)
- ✅ CSRF Protection (state token)
- ✅ SQL Injection Prevention (PDO prepared statements)
- ✅ CORS Headers configurados
- ✅ HTTPS ready (configurable en .env)

## 🐛 Troubleshooting

### Error: "Estado CSRF inválido"
- Limpia las cookies del navegador
- Verifica que `session_start()` esté al inicio de los archivos

### Error: "No autenticado"
- Verifica que la sesión se está creando correctamente
- Revisa que `$_SESSION['user_id']` existe después del callback

### Error de conexión a BD
- Verifica credenciales en `.env` o `config.php`
- Asegúrate de que MySQL está corriendo
- Ejecuta las migraciones SQL

### Google OAuth no funciona
- Verifica `GOOGLE_CLIENT_ID` en `.env`
- Confirma que el `Redirect URI` está registrado en Google Cloud Console
- Intenta en incógnito (sin cookies cacheadas)

## 📚 Próximos Pasos

1. **Crear interfaz de juego** (`/player/quiz.php`)
2. **Dashboard de host** (`/anfitrion/dashboard.php`)
3. **Sistema de puntuación en vivo**
4. **Leaderboards globales**
5. **Sistema de logros/achievements**
6. **Chat en tiempo real durante juegos**

## 📄 Licencia

MIT License - Libre para usar y modificar

## 👤 Autor

ChivoQuiz Team

---

**¿Necesitas ayuda?** Revisa los comentarios en el código o crea un issue.
