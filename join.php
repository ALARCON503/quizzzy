<?php
/**
 * ============================================================
 *  ChivoQuiz — Sala de Espera del Jugador
 *  player/join.php
 *  
 *  Pantalla para entrar con código y nombre
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config.php';

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Unirse a Sesión</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Unbounded:wght@700;900&display=swap" rel="stylesheet"/>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

    :root{
      --lime:#04518f;
      --teal:#0d1f2d;
      --teal2:#162a3a;
      --cream:#faf7f0;
      --muted:#6b8399;
      --white:#ffffff;
      --cyan:#02cfe1;
    }

    body{
      font-family:'Space Grotesk',sans-serif;
      background:var(--cream);
      min-height:100dvh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:2rem 1rem;
    }

    .container{
      background:var(--teal);
      border-radius:20px;
      padding:3rem 2rem;
      max-width:500px;
      width:100%;
      box-shadow:0 10px 40px rgba(0,0,0,.2);
      color:white;
    }

    .title{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:2.5rem;
      color:var(--cream);
      margin-bottom:1rem;
      text-align:center;
    }

    .subtitle{
      color:var(--muted);
      text-align:center;
      margin-bottom:2rem;
      font-size:1.1rem;
    }

    .form-group{
      margin-bottom:1.5rem;
    }

    .form-label{
      display:block;
      margin-bottom:.7rem;
      font-weight:700;
      color:var(--cream);
    }

    .form-input{
      width:100%;
      padding:1rem;
      border:2px solid rgba(2,207,225,.3);
      border-radius:12px;
      background:rgba(255,255,255,.05);
      color:white;
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      transition:border-color .2s;
    }

    .form-input::placeholder{
      color:var(--muted);
    }

    .form-input:focus{
      outline:none;
      border-color:var(--cyan);
      background:rgba(2,207,225,.1);
    }

    .form-input.code{
      font-size:1.5rem;
      font-weight:700;
      letter-spacing:.1em;
      text-transform:uppercase;
      text-align:center;
    }

    .btn{
      width:100%;
      padding:1.2rem;
      border:none;
      border-radius:12px;
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.1rem;
      cursor:pointer;
      transition:opacity .2s;
      margin-top:1rem;
    }

    .btn:hover{
      opacity:.8;
    }

    .btn-primary{
      background:var(--cyan);
      color:var(--teal);
    }

    .btn-secondary{
      background:rgba(255,255,255,.1);
      color:white;
      border:2px solid var(--cyan);
      margin-top:.5rem;
    }

    .info-box{
      background:rgba(2,207,225,.1);
      border:2px solid rgba(2,207,225,.3);
      border-radius:12px;
      padding:1.5rem;
      margin-bottom:2rem;
      color:var(--cream);
      font-size:.95rem;
      line-height:1.6;
    }

    .info-box strong{
      color:var(--cyan);
    }

    .error{
      background:rgba(234,67,53,.2);
      border:2px solid rgba(234,67,53,.5);
      border-radius:8px;
      padding:1rem;
      color:#ffcccc;
      margin-bottom:1.5rem;
      display:none;
    }

    .spinner{
      display:none;
      width:20px;
      height:20px;
      border:3px solid rgba(255,255,255,.3);
      border-top-color:var(--cyan);
      border-radius:50%;
      animation:spin 1s linear infinite;
      margin:0 auto;
    }

    @keyframes spin{
      to{transform:rotate(360deg)}
    }

    .logo{
      text-align:center;
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.3rem;
      color:var(--cyan);
      margin-bottom:2rem;
    }

    @media(max-width:500px){
      .container{
        padding:2rem 1.5rem;
      }

      .title{
        font-size:2rem;
      }
    }
  </style>
</head>
<body>

<div class="container">
  <div class="logo">🎮 ChivoQuiz</div>

  <h1 class="title">Unirse a Sesión</h1>
  <p class="subtitle">Ingresa el código de tu amigo</p>

  <div class="info-box">
    <strong>💡 Tip:</strong> Pide el código a quien está dirigiendo el juego y escribe tu nickname.
  </div>

  <div class="error" id="errorMsg"></div>

  <form onsubmit="handleSubmit(event)">
    <div class="form-group">
      <label class="form-label">Código de Sesión</label>
      <input type="text" class="form-input code" id="gameCode" placeholder="ABC123" maxlength="6" autofocus required>
    </div>

    <div class="form-group">
      <label class="form-label">Tu Nickname</label>
      <input type="text" class="form-input" id="nickname" placeholder="Tu nombre aquí" maxlength="30" required>
    </div>

    <div class="spinner" id="spinner"></div>

    <button type="submit" class="btn btn-primary" id="submitBtn">
      Entrar al Juego ▶
    </button>

    <button type="button" class="btn btn-secondary" onclick="window.location.href='/game.php'">
      Volver al Dashboard
    </button>
  </form>
</div>

<script>
  const form = document.querySelector('form');
  const codeInput = document.getElementById('gameCode');
  const nicknameInput = document.getElementById('nickname');
  const submitBtn = document.getElementById('submitBtn');
  const spinner = document.getElementById('spinner');
  const errorMsg = document.getElementById('errorMsg');

  // Auto-maiúsculas en código
  codeInput.addEventListener('input', (e) => {
    e.target.value = e.target.value.toUpperCase();
  });

  async function handleSubmit(e) {
    e.preventDefault();

    const code = codeInput.value.trim();
    const nickname = nicknameInput.value.trim();

    if (!code || code.length < 4) {
      showError('Código inválido');
      return;
    }

    if (!nickname || nickname.length < 2) {
      showError('Nickname debe tener mínimo 2 caracteres');
      return;
    }

    submitBtn.disabled = true;
    spinner.style.display = 'block';
    errorMsg.style.display = 'none';

    try {
      const response = await fetch('/api/player/join-session.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code, nickname })
      });

      const data = await response.json();

      if (data.status === 'success') {
        // Guardar en localStorage para la sesión del juego
        localStorage.setItem('sessionId', data.data.session_id);
        localStorage.setItem('participantId', data.data.participant_id);
        localStorage.setItem('playerNickname', data.data.nickname);

        // Ir a sala de espera
        window.location.href = `/player/lobby.php?session_id=${data.data.session_id}&participant_id=${data.data.participant_id}`;
      } else {
        showError(data.message || 'Error al unirse');
      }
    } catch (error) {
      showError('Error de conexión');
      console.error('Error:', error);
    } finally {
      submitBtn.disabled = false;
      spinner.style.display = 'none';
    }
  }

  function showError(msg) {
    errorMsg.textContent = msg;
    errorMsg.style.display = 'block';
  }

  // Cargar valores desde localStorage si existen
  window.addEventListener('load', () => {
    const savedCode = localStorage.getItem('lastGameCode');
    if (savedCode) {
      codeInput.value = savedCode;
      nicknameInput.focus();
    }
  });
</script>

</body>
</html>
