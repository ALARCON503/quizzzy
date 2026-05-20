# 🚀 ChivoQuiz — Inicio Rápido

## ⚡ En 5 minutos está funcionando

### Paso 1: Ejecutar Instalación

**Windows:**
```bash
install.bat
```

**Linux/Mac:**
```bash
bash install.sh
```

### Paso 2: Obtener Credenciales de Google

1. Ve a [Google Cloud Console](https://console.cloud.google.com/)
2. Crea un nuevo proyecto (o usa uno existente)
3. Ve a **Credenciales** → **Crear credenciales** → **ID de cliente OAuth**
4. Selecciona **Aplicación web**
5. En "Orígenes autorizados de JavaScript", agrega:
   ```
   http://localhost
   http://127.0.0.1
   ```
6. En "URIs de redireccionamiento autorizados", agrega:
   ```
   http://localhost/auth/google-callback.php
   http://127.0.0.1/auth/google-callback.php
   ```
7. Copia el **Client ID** y **Client Secret**

### Paso 3: Configurar Variables de Entorno

Abre el archivo `.env` en la raíz del proyecto:

```env
GOOGLE_CLIENT_ID=PEGA_TU_CLIENT_ID_AQUI
GOOGLE_CLIENT_SECRET=PEGA_TU_CLIENT_SECRET_AQUI
```

### Paso 4: ¡Listo!

Abre tu navegador en:
```
http://localhost
```

Haz clic en "Continuar con Google" y ¡a jugar! 🎮

---

## 📊 Estructura del Sistema

```
Flujo de Autenticación:
1. Usuario visita http://localhost/
2. Hace clic en "Continuar con Google"
3. Es redirigido a Google para autorizar
4. Google redirige a /auth/google-callback.php con un código
5. El servidor intercambia el código por un token
6. Se crea la sesión del usuario
7. Es redirigido a /game.php (Dashboard)
```

```
Estructura de URLs:
/                         → Página de login (index.php)
/game.php                 → Dashboard (lista de quizzes)
/player/quiz.php?id=123   → Jugar un quiz
/auth/google-callback.php → Callback de Google OAuth
/auth/logout.php          → Cerrar sesión
/api/quizzes.php          → API: Obtener quizzes
/api/quiz-detail.php      → API: Detalles de quiz
/api/submit-answers.php   → API: Enviar respuestas
```

## 🔍 Verificar que Todo Funciona

1. **Base de Datos:**
   ```bash
   mysql -u inuedusv_quizz -p inuedusv_quizz
   > SHOW TABLES;
   ```
   Deberías ver: `users`, `user_quizzes`, `questions`, etc.

2. **PHP:**
   ```bash
   curl http://localhost/
   ```
   Deberías ver la página de login

3. **Google OAuth:**
   - Haz clic en "Continuar con Google"
   - Deberías ser redirigido a Google
   - Después de autorizar, deberías llegar al dashboard

## ⚠️ Problemas Comunes

### "Error: CORS Policy"
- Verifica que `config.php` esté en la raíz
- Asegúrate que no hay conflictos de headers CORS

### "No autenticado"
- Limpia cookies del navegador
- Intenta en modo incógnito
- Verifica que `session_start()` está al inicio de `game.php`

### "Error de conexión a BD"
- Verifica que MySQL está corriendo
- Ejecuta: `mysql -u inuedusv_quizz -p`
- Verifica credenciales en `.env`

### "Google OAuth no funciona"
- Verifica que Client ID/Secret están correctos en `.env`
- Confirma que el Redirect URI está registrado en Google Cloud Console
- Intenta en incógnito (evita cookies cacheadas)

## 📚 Próximos Pasos

- [ ] Crear la interfaz de juego en `/player/quiz.php`
- [ ] Implementar sistema de puntuación en vivo
- [ ] Crear dashboard para hosts (crear quizzes)
- [ ] Agregar leaderboards globales
- [ ] Sistema de logros y badges
- [ ] Chat en tiempo real

## 💡 Tips

- **Desarrollo:** Abre `config.php` y verifica que `APP_ENV=local`
- **Producción:** Cambia a `APP_ENV=production` (oculta errores en pantalla)
- **Debug:** Revisa los logs en `php_errors.log` si algo falla

---

**¿Necesitas ayuda?** Revisa el archivo `README.md` para documentación completa.
