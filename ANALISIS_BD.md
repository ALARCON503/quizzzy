# 📊 ANÁLISIS COMPLETO DE BD - ChivoQuiz

## Estructura Actual de Base de Datos

### 🔑 Tablas Principales

```
┌─────────────────────────────────────────────────────────┐
│                    FLUJO GENERAL                         │
└─────────────────────────────────────────────────────────┘

1. USUARIOS Y AUTENTICACIÓN
   users (id, google_id, email, name, avatar_url, ...)
   └─→ roles (id, name)
   
2. CREACIÓN DE QUIZZES (ANFITRIÓN)
   quizzes (id, owner_id, title, description, ...)
   └─→ categories (id, name)
   └─→ questions (id, quiz_id, question_text, ...)
       └─→ answer_options (id, question_id, answer_text, is_correct)
       └─→ question_types (id, code: single, multiple, etc)
   
3. JUEGO EN VIVO
   game_sessions (id, quiz_id, host_id, game_code, status, ...)
   ├─→ game_participants (id, game_session_id, user_id, score, ...)
   ├─→ game_questions (id, game_session_id, question_id, status, ...)
   │  └─→ player_responses (id, game_question_id, participant_id, answer_option_id, ...)
   └─→ game_invitations (id, game_session_id, invited_email, token, ...)

4. LOGROS Y ESTADÍSTICAS
   leaderboards (id, quiz_id, user_id, score, period, ...)
   achievements (id, code, name, ...)
   player_powerups (id, participant_id, powerup_type_id, ...)
```

---

## 📋 Detalle de Tablas Críticas

### 1. **game_sessions** (Sesión de Juego en Vivo)
```sql
Columnas clave:
- id: ID único de sesión
- quiz_id: Qué quiz se está jugando
- host_id: Quién dirigeé el juego (anfitrión)
- game_code: Código para que jugadores se unan (ej: "ABC123")
- status: lobby, countdown, active, paused, reviewing, finished
- current_question_index: Qué pregunta va ahora
- show_leaderboard: ¿Mostrar ranking en vivo?
- show_answers: ¿Mostrar respuestas correctas?
```

### 2. **game_participants** (Jugadores Conectados)
```sql
Columnas clave:
- id: ID del participante en esta sesión
- game_session_id: A qué sesión pertenece
- user_id: Qué usuario (NULL si invitado sin cuenta)
- nickname: Nombre mostrado durante juego
- avatar_url: Foto del jugador
- score: Puntos acumulados
- correct_count: Respuestas correctas
- is_active: ¿Jugador sigue conectado?
- joined_at: Cuándo entró
```

### 3. **game_questions** (Preguntas de la Sesión)
```sql
Columnas clave:
- id: ID en la sesión
- game_session_id: A qué sesión pertenece
- question_id: Qué pregunta es (de tabla questions)
- sort_order: Orden en que aparece
- time_limit: Segundos para responder
- points: Puntos posibles
- status: pending, active, reviewing, done
- started_at: Cuándo se mostró la pregunta
- ended_at: Cuándo se cerró respuesta
```

### 4. **player_responses** (Respuestas de Jugadores)
```sql
Columnas clave:
- id: ID de respuesta
- game_question_id: A qué pregunta respondió
- participant_id: Qué jugador
- answer_option_id: Qué opción seleccionó
- is_correct: ¿Fue correcta?
- points_earned: Puntos ganados
- response_time_ms: Milisegundos en responder
- bonus_points: Bonus por rapidez/racha
- created_at: Cuándo respondió
```

---

## 🎯 Flujos de Datos

### **Flujo 1: ANFITRIÓN CREA Y JUEGA**

```
1. Anfitrión crea QUIZ
   → quizzes (insert)
   → questions (inserts)
   → answer_options (inserts)

2. Anfitrión inicia sesión de JUEGO EN VIVO
   → game_sessions (insert)
   → game_code generado: "ABC123"
   → Comparte código con jugadores
   
3. Anfitrión CORRE el juego
   → game_sessions.status = 'active'
   → game_questions.status = 'active' (pregunta actual)
   → ESPERA respuestas de jugadores
   
4. Anfitrión AVANZA a siguiente pregunta
   → game_questions.status = 'done' (pregunta anterior)
   → game_questions.status = 'active' (siguiente)
   → CALCULA puntos de respuestas
   
5. Anfitrión ve LEADERBOARD EN VIVO
   → SELECT participants ORDER BY score DESC
   → Actualiza cada 500ms
   
6. Anfitrión TERMINA juego
   → game_sessions.status = 'finished'
   → Jugadores ven resultados finales
```

### **Flujo 2: JUGADOR PARTICIPA**

```
1. Jugador ve CÓDIGO en pantalla o recibe ENLACE
   → Lee código: "ABC123"
   
2. Jugador SE UNE a sesión
   → game_participants (insert)
   → Se muestra nombre del jugador
   → ESPERA en sala de espera
   
3. Anfitrión INICIA juego
   → game_sessions.status cambia a 'active'
   → Jugador ve PRIMERA PREGUNTA
   
4. Jugador VE PREGUNTA Y OPCIONES
   → Timer: 30 segundos (ejemplo)
   → Opciones como botones clickeables
   
5. Jugador RESPONDE
   → player_responses (insert)
   → Se calcula si es correcta
   → Se suman puntos
   
6. Jugador VE FEEDBACK
   → ✓ Respuesta correcta (verde)
   → ✗ Respuesta incorrecta (rojo)
   → Respuesta correcta mostrada
   → ESPERA siguiente pregunta
   
7. Jugador VE LEADERBOARD
   → Ranking actualizado
   → Ve su posición
   
8. Anfitrión TERMINA
   → Jugador ve PUNTUACIÓN FINAL
   → Opción de "Jugar de Nuevo"
```

---

## 🔄 Estados de game_sessions

```
┌──────────────┐
│    lobby     │ ← Anfitrión configura, jugadores se unen
└──────┬───────┘
       │
       ↓
┌──────────────┐
│  countdown   │ ← 5 seg antes de empezar (opcional)
└──────┬───────┘
       │
       ↓
┌──────────────┐
│   active     │ ← Corriendo preguntas
├──────┬───────┤
│      │       │
│      ↓       │
│  paused      │ ← Anfitrión pausó
│      │       │
│      ↓       │
│   active     │ ← Reanudó
│      │       │
│      ↓
└──────┬───────┘
       │
       ↓
┌──────────────┐
│  reviewing   │ ← Mostrando respuestas
└──────┬───────┘
       │
       ↓
┌──────────────┐
│  finished    │ ← Juego terminado
└──────────────┘
```

---

## 📱 Vistas/Pantallas Necesarias

### **ANFITRIÓN (Host)**

1. **Dashboard Host**
   - Mis quizzes (crear, editar, eliminar)
   - Estadísticas por quiz
   - Última actividad

2. **Editor de Quiz**
   - Crear pregunta
   - Agregar opciones
   - Reordenar preguntas
   - Previsualizar

3. **Lobby (Antes de juego)**
   - Código de sesión: "ABC123"
   - Lista de participantes que se unen EN VIVO
   - Botón para iniciar juego
   - Configuración rápida

4. **Pantalla de Juego (Host)**
   - Pregunta en grande (para que todos vean)
   - Opciones pero BLOQUEADAS (no puede responder)
   - Timer visual
   - Botón "Siguiente pregunta"
   - Botón "Mostrar respuestas"
   - Vista parcial de leaderboard

5. **Leaderboard**
   - TOP 10 jugadores
   - Score actual
   - Respuestas correctas
   - Actualización en tiempo real

6. **Resultados Finales**
   - Podium (1º, 2º, 3º)
   - Tabla completa de puntuaciones
   - Estadísticas (% correcto, promedio tiempo)

---

### **JUGADOR (Player)**

1. **Sala de Espera (Lobby)**
   - Mostrar código o link para otros
   - Participantes conectados
   - "Esperando que anfitrión inicie..."
   - Avatar y nombre propio

2. **Pantalla de Pregunta**
   - Pregunta en grande
   - Opciones como BOTONES grandes
   - Timer con barra visual
   - Su nombre/avatar arriba
   - "Pregunta X de Y"

3. **Pantalla de Feedback**
   - Respuesta fue: ✓ CORRECTO o ✗ INCORRECTO
   - Respuesta correcta mostrada
   - Puntos ganados
   - Leaderboard actualizado
   - "Siguiente pregunta en 3... 2... 1..."

4. **Leaderboard**
   - Top 5-10 con sus avatares
   - Puesto actual destacado
   - Actualización en tiempo real

5. **Resultados Finales**
   - Puntuación final
   - Puesto final
   - Botón "Ir al Dashboard"

---

## 🔌 APIs Necesarias

### **Para Anfitrión**

```
POST   /api/host/quizzes              → Crear quiz
GET    /api/host/quizzes              → Listar mis quizzes
PUT    /api/host/quizzes/{id}         → Editar quiz
DELETE /api/host/quizzes/{id}         → Eliminar quiz

POST   /api/host/quizzes/{id}/questions    → Agregar pregunta
PUT    /api/host/quizzes/{id}/questions/{qid} → Editar pregunta
DELETE /api/host/quizzes/{id}/questions/{qid} → Eliminar pregunta

POST   /api/host/sessions             → Iniciar sesión de juego
GET    /api/host/sessions/{id}        → Ver detalles sesión
PUT    /api/host/sessions/{id}        → Actualizar estado (active, paused, finished)
DELETE /api/host/sessions/{id}        → Cancelar sesión

GET    /api/host/sessions/{id}/participants  → Listar jugadores conectados
GET    /api/host/sessions/{id}/leaderboard   → Leaderboard en vivo
GET    /api/host/sessions/{id}/current-question → Pregunta actual

POST   /api/host/sessions/{id}/next-question     → Avanzar a siguiente
POST   /api/host/sessions/{id}/show-answers      → Mostrar respuestas
GET    /api/host/sessions/{id}/question-stats    → Estadísticas de pregunta
```

### **Para Jugador**

```
POST   /api/player/sessions/join      → Unirse con código
GET    /api/player/sessions/{id}      → Detalles de sesión actual
GET    /api/player/sessions/{id}/current-question → Pregunta actual
POST   /api/player/responses          → Enviar respuesta
GET    /api/player/sessions/{id}/leaderboard → Leaderboard en vivo
GET    /api/player/sessions/{id}/results  → Resultados finales
```

---

## ⚡ WebSocket / Real-Time (Opcional pero Recomendado)

Para sincronizar en tiempo real sin polling:

```
WebSocket eventos:
- participant_joined      → Nuevo jugador se unió
- participant_left        → Jugador se fue
- question_started        → Anfitrión inició pregunta
- question_ended          → Se cerró respuesta
- response_submitted      → Jugador respondió
- leaderboard_updated     → Ranking cambió
- game_finished           → Juego terminó
- participant_kicked      → Anfitrión expulsó a jugador
```

---

## 🔐 Validaciones Críticas

```
1. Unirse a sesión
   ✓ game_code existe
   ✓ Status es 'lobby' o 'active'
   ✓ max_players no excedido
   ✓ Usuario no está ya en la sesión

2. Responder pregunta
   ✓ Usuario es participante
   ✓ game_question status es 'active'
   ✓ question_id existe
   ✓ answer_option_id existe
   ✓ No ha respondido ya

3. Avanzar pregunta (anfitrión)
   ✓ Usuario es host
   ✓ Status es 'active'
   ✓ Hay siguiente pregunta
   ✓ Tiempo límite pasó o anfitrión presionó botón

4. Crear quiz
   ✓ Título no vacío
   ✓ Al menos 3 preguntas
   ✓ Cada pregunta tiene opciones

5. Iniciar sesión
   ✓ Quiz existe
   ✓ Usuario es owner
   ✓ Generar código único (6 caracteres)
   ✓ Código no existe en sesiones activas
```

---

## 📊 Índices Recomendados

```sql
-- Para búsquedas rápidas
CREATE INDEX idx_game_sessions_status ON game_sessions(status);
CREATE INDEX idx_game_sessions_code ON game_sessions(game_code);
CREATE INDEX idx_game_participants_session ON game_participants(game_session_id);
CREATE INDEX idx_player_responses_participant ON player_responses(participant_id);
CREATE INDEX idx_player_responses_question ON player_responses(game_question_id);
CREATE INDEX idx_quizzes_owner ON quizzes(owner_id);
CREATE INDEX idx_questions_quiz ON questions(quiz_id);
```

---

## 🎯 Resumen de Estado Actual

| Aspecto | Estado | Nota |
|---------|--------|------|
| BD Estructura | ✅ Excelente | Todas las tablas necesarias |
| Autenticación | ✅ OAuth Google | Funcional |
| Crear Quiz | ⚠️ Pendiente | API necesaria |
| Juego en Vivo | ⚠️ Parcial | APIs necesarias |
| UI Anfitrión | ❌ Pendiente | TODO |
| UI Jugador | ⚠️ Básica | Necesita mejorar |
| Sync Tiempo Real | ❌ Pendiente | WebSocket o polling |

---

## ✅ Próximos Pasos

1. **Crear APIs de anfitrión** (crear, editar, iniciar quiz)
2. **Crear UI Dashboard del anfitrión**
3. **Crear pantalla de juego del anfitrión**
4. **Mejorar UI del jugador** (mejor diseño, feedback visual)
5. **Agregar sincronización en tiempo real** (WebSocket o Server-Sent Events)
6. **Sistema de puntuación avanzado**
7. **Power-ups y bonificaciones**

