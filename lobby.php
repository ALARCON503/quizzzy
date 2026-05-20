<?php
/**
 * ============================================================
 *  ChivoQuiz — Sala de Espera del Jugador
 *  player/lobby.php?session_id=X&participant_id=Y
 *  
 *  Esperar a que anfitrión inicie el juego
 * ============================================================
 */

declare(strict_types=1);

$session_id = (int) ($_GET['session_id'] ?? 0);
$participant_id = (int) ($_GET['participant_id'] ?? 0);

if (!$session_id || !$participant_id) {
    header('Location: /player/join.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Sala de Espera</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Unbounded:wght@700;900&display=swap" rel="stylesheet"/>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

    :root{
      --teal:#0d1f2d;
      --cream:#faf7f0;
      --muted:#6b8399;
      --white:#ffffff;
      --cyan:#02cfe1;
    }

    body{
      font-family:'Space Grotesk',sans-serif;
      background:linear-gradient(135deg, var(--teal) 0%, #0a1420 100%);
      min-height:100dvh;
      display:flex;
      align-items:center;
      justify-content:center;
      color:white;
    }

    .container{
      text-align:center;
      max-width:600px;
      padding:2rem;
    }

    .logo{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:3rem;
      color:var(--cream);
      margin-bottom:1rem;
    }

    .title{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:2.2rem;
      color:var(--cyan);
      margin-bottom:1.5rem;
    }

    .status{
      font-size:1.1rem;
      color:var(--muted);
      margin-bottom:2rem;
    }

    .loading-dots{
      font-size:1.5rem;
      color:var(--cyan);
      margin:.5rem 0;
      animation:dots 1.5s steps(4, end) infinite;
    }

    @keyframes dots{
      0%, 20%{content:""}
      40%{content:"●"}
      60%{content:"●●"}
      80%{content:"●●●"}
    }

    .players-container{
      background:rgba(255,255,255,.05);
      border:2px solid rgba(2,207,225,.2);
      border-radius:16px;
      padding:2rem;
      margin:2rem 0;
    }

    .players-title{
      font-weight:700;
      font-size:1rem;
      color:var(--muted);
      text-transform:uppercase;
      letter-spacing:.05em;
      margin-bottom:1rem;
    }

    .players-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit, minmax(100px, 1fr));
      gap:1rem;
    }

    .player-badge{
      background:rgba(2,207,225,.1);
      border:2px solid rgba(2,207,225,.3);
      border-radius:12px;
      padding:1rem;
      color:white;
      font-weight:600;
    }

    .player-count{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:3rem;
      color:var(--cyan);
      margin:1rem 0;
    }

    .pulse{
      animation:pulse 2s ease-in-out infinite;
    }

    @keyframes pulse{
      0%, 100%{opacity:1}
      50%{opacity:.5}
    }

    .btn{
      background:var(--cyan);
      color:var(--teal);
      border:none;
      padding:1.2rem 2rem;
      border-radius:12px;
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1rem;
      cursor:pointer;
      margin-top:2rem;
      transition:opacity .2s;
    }

    .btn:hover{
      opacity:.8;
    }

    .countdown{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.3rem;
      color:var(--cyan);
      margin-top:2rem;
    }

    @media(max-width:600px){
      .logo{
        font-size:2.5rem;
      }

      .title{
        font-size:1.8rem;
      }

      .player-count{
        font-size:2.5rem;
      }
    }
  </style>
</head>
<body>

<div class="container">
  <div class="logo">🎮</div>

  <h1 class="title">Sala de Espera</h1>

  <p class="status">
    Esperando a que el anfitrión inicie el juego
    <div class="loading-dots">●●●</div>
  </p>

  <div class="players-container">
    <div class="players-title">👥 Jugadores Conectados</div>
    <div class="player-count pulse" id="playerCount">1</div>
    <div class="players-grid" id="playersGrid">
      <div class="player-badge" id="playerNickname">Tú</div>
    </div>
  </div>

  <p style="color:var(--muted);">Cuando todos estén listos, el anfitrión iniciará el juego...</p>

  <button class="btn" onclick="leaveGame()">← Salir</button>

  <div class="countdown" id="countdown"></div>
</div>

<script>
  const SESSION_ID = <?php echo $session_id; ?>;
  const PARTICIPANT_ID = <?php echo $participant_id; ?>;

  let gameStarted = false;
  let pollInterval = null;

  async function pollGameStatus() {
    try {
      const response = await fetch(`/api/player/current-question.php?session_id=${SESSION_ID}&participant_id=${PARTICIPANT_ID}`);
      const data = await response.json();

      if (data.status === 'success' && data.data) {
        gameStarted = true;
        clearInterval(pollInterval);
        window.location.href = `/player/game.php?session_id=${SESSION_ID}&participant_id=${PARTICIPANT_ID}`;
      }
    } catch (error) {
      console.error('Poll error:', error);
    }
  }

  async function updatePlayerCount() {
    try {
      const response = await fetch(`/api/host/participants.php?session_id=${SESSION_ID}`);
      const data = await response.json();

      if (data.status === 'success') {
        const count = data.data.length;
        document.getElementById('playerCount').textContent = count;

        // Mostrar últimos 5 jugadores
        const latest = data.data.slice(-5);
        const grid = document.getElementById('playersGrid');
        grid.innerHTML = latest.map(p => `
          <div class="player-badge">${escapeHtml(p.nickname.substring(0, 10))}</div>
        `).join('');
      }
    } catch (error) {
      console.error('Update error:', error);
    }
  }

  function leaveGame() {
    if (confirm('¿Salir de la sala?')) {
      localStorage.removeItem('sessionId');
      localStorage.removeItem('participantId');
      window.location.href = '/player/join.php';
    }
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Comenzar polling
  updatePlayerCount();
  pollInterval = setInterval(() => {
    pollGameStatus();
    updatePlayerCount();
  }, 1000);

  window.addEventListener('unload', () => {
    if (pollInterval) clearInterval(pollInterval);
  });
</script>

</body>
</html>
