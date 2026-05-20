<?php
/**
 * ============================================================
 *  ChivoQuiz — Pantalla de Juego Anfitrión
 *  anfitrion/play.php?quiz_id=123
 *  
 *  Mostrar pregunta, ver respuestas, leaderboard en vivo
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$quiz_id = (int) ($_GET['quiz_id'] ?? 0);

if (!$quiz_id) {
    die('Quiz ID es requerido');
}

$user_name = htmlspecialchars($_SESSION['user_name'] ?? '');

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Anfitrión</title>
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
      --correct:#34A853;
      --wrong:#EA4335;
    }

    body{
      font-family:'Space Grotesk',sans-serif;
      background:var(--teal);
      min-height:100dvh;
      display:flex;
      color:white;
      overflow:hidden;
    }

    /* Sección Izquierda - Pregunta */
    .main-section{
      flex:2;
      display:flex;
      flex-direction:column;
      padding:2rem;
      border-right:2px solid rgba(255,255,255,.1);
    }

    .header-top{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:2rem;
      padding-bottom:1rem;
      border-bottom:2px solid var(--cyan);
    }

    .quiz-info{
      display:flex;
      flex-direction:column;
      gap:.5rem;
    }

    .quiz-title{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.5rem;
      color:var(--cream);
    }

    .game-code{
      background:rgba(255,255,255,.1);
      padding:.5rem 1rem;
      border-radius:8px;
      font-weight:700;
      letter-spacing:.1em;
      display:inline-block;
      width:fit-content;
    }

    .timer-badge{
      background:var(--wrong);
      padding:.8rem 1.5rem;
      border-radius:10px;
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.5rem;
      text-align:center;
    }

    /* Pregunta */
    .question-section{
      flex:1;
      display:flex;
      flex-direction:column;
      justify-content:center;
      gap:2rem;
    }

    .question-text{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:2.5rem;
      line-height:1.2;
      color:var(--cream);
    }

    .answers-grid{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:1rem;
    }

    .answer-btn{
      background:rgba(255,255,255,.1);
      border:2px solid transparent;
      border-radius:12px;
      padding:2rem;
      color:white;
      font-weight:700;
      font-size:1.2rem;
      cursor:pointer;
      transition:all .2s;
      font-family:'Space Grotesk',sans-serif;
      text-align:center;
    }

    .answer-btn:hover{
      border-color:var(--cyan);
      background:rgba(2,207,225,.1);
    }

    .answer-btn.correct{
      background:var(--correct);
      border-color:var(--correct);
    }

    .answer-btn.wrong{
      background:var(--wrong);
      border-color:var(--wrong);
    }

    /* Response Stats */
    .response-stats{
      display:grid;
      grid-template-columns:1fr 1fr 1fr 1fr;
      gap:1rem;
      margin-top:2rem;
      padding:1.5rem;
      background:rgba(255,255,255,.05);
      border-radius:12px;
    }

    .stat{
      text-align:center;
    }

    .stat-value{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:2rem;
      color:var(--cyan);
    }

    .stat-label{
      font-size:.85rem;
      color:var(--muted);
      text-transform:uppercase;
      letter-spacing:.05em;
      margin-top:.5rem;
    }

    /* Sección Derecha - Leaderboard */
    .leaderboard-section{
      flex:1;
      display:flex;
      flex-direction:column;
      padding:2rem;
      background:rgba(255,255,255,.02);
    }

    .leaderboard-title{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.3rem;
      margin-bottom:1.5rem;
      color:var(--cyan);
    }

    .leaderboard{
      flex:1;
      overflow-y:auto;
      display:flex;
      flex-direction:column;
      gap:.8rem;
    }

    .leaderboard-item{
      display:flex;
      align-items:center;
      gap:1rem;
      padding:1rem;
      background:rgba(255,255,255,.05);
      border-radius:8px;
      transition:background .2s;
    }

    .leaderboard-item:hover{
      background:rgba(255,255,255,.1);
    }

    .rank-badge{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.3rem;
      width:40px;
      height:40px;
      background:var(--cyan);
      color:var(--teal);
      display:flex;
      align-items:center;
      justify-content:center;
      border-radius:50%;
      flex-shrink:0;
    }

    .rank-badge.first{
      background:#FFD700;
    }

    .rank-badge.second{
      background:#C0C0C0;
    }

    .rank-badge.third{
      background:#CD7F32;
    }

    .player-info{
      flex:1;
      display:flex;
      flex-direction:column;
      gap:.25rem;
    }

    .player-name{
      font-weight:700;
      color:white;
    }

    .player-stats{
      font-size:.8rem;
      color:var(--muted);
    }

    .player-score{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.3rem;
      color:var(--cyan);
      text-align:right;
    }

    /* Controles */
    .controls{
      display:flex;
      gap:1rem;
      margin-top:2rem;
      padding-top:2rem;
      border-top:2px solid rgba(255,255,255,.1);
    }

    .btn{
      flex:1;
      padding:1rem;
      border:none;
      border-radius:8px;
      font-weight:700;
      cursor:pointer;
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      transition:opacity .2s;
    }

    .btn:hover{
      opacity:.8;
    }

    .btn-next{
      background:var(--cyan);
      color:var(--teal);
    }

    .btn-finish{
      background:var(--correct);
      color:white;
    }

    /* Lobby */
    .lobby-container{
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      gap:2rem;
      text-align:center;
    }

    .lobby-title{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:3rem;
      color:var(--cream);
    }

    .lobby-code{
      background:var(--cyan);
      color:var(--teal);
      padding:2rem;
      border-radius:16px;
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:3rem;
      letter-spacing:.1em;
    }

    .participants-count{
      font-size:1.3rem;
      color:var(--muted);
      margin-top:1rem;
    }

    .btn-start{
      background:var(--correct);
      color:white;
      padding:1.5rem 3rem;
      border:none;
      border-radius:12px;
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.3rem;
      cursor:pointer;
      margin-top:2rem;
      transition:opacity .2s;
    }

    .btn-start:hover{
      opacity:.8;
    }

    @media(max-width:1200px){
      body{
        flex-direction:column;
      }

      .main-section{
        border-right:none;
        border-bottom:2px solid rgba(255,255,255,.1);
      }

      .answers-grid{
        grid-template-columns:1fr;
      }

      .response-stats{
        grid-template-columns:1fr 1fr;
      }
    }
  </style>
</head>
<body>

<div class="main-section">
  <div class="header-top">
    <div class="quiz-info">
      <div class="quiz-title" id="quizTitle">Cargando quiz...</div>
      <div class="game-code">Código: <span id="gameCode">--</span></div>
    </div>
    <div class="timer-badge" id="timerBadge">30</div>
  </div>

  <!-- Lobby -->
  <div class="question-section" id="lobbyView">
    <div class="lobby-container">
      <div class="lobby-title">🎮 Sala de Espera</div>
      <p style="font-size:1.1rem;color:var(--muted);">Comparte este código:</p>
      <div class="lobby-code" id="displayCode">ABC123</div>
      <p class="participants-count">Participantes: <span id="participantCount">0</span></p>
      <button class="btn-start" onclick="startGame()">Iniciar Juego ▶</button>
    </div>
  </div>

  <!-- Game View -->
  <div class="question-section" id="gameView" style="display:none;">
    <div class="question-text" id="questionText">Loading...</div>
    <div class="answers-grid" id="answersGrid"></div>

    <div class="response-stats">
      <div class="stat">
        <div class="stat-value" id="respondedCount">0</div>
        <div class="stat-label">Respondieron</div>
      </div>
      <div class="stat">
        <div class="stat-value" id="correctCount">0</div>
        <div class="stat-label">Correctas</div>
      </div>
      <div class="stat">
        <div class="stat-value" id="incorrectCount">0</div>
        <div class="stat-label">Incorrectas</div>
      </div>
      <div class="stat">
        <div class="stat-value" id="percentageCorrect">0%</div>
        <div class="stat-label">Acierto</div>
      </div>
    </div>

    <div class="controls">
      <button class="btn btn-next" onclick="nextQuestion()">Siguiente Pregunta →</button>
      <button class="btn btn-finish" onclick="finishGame()">Terminar Juego</button>
    </div>
  </div>
</div>

<!-- Leaderboard -->
<div class="leaderboard-section">
  <div class="leaderboard-title">🏆 Leaderboard EN VIVO</div>
  <div class="leaderboard" id="leaderboard">
    <div style="text-align:center;color:var(--muted);">Cargando...</div>
  </div>
</div>

<script>
  const QUIZ_ID = <?php echo $quiz_id; ?>;
  let sessionId = null;
  let gameCode = null;
  let gameActive = false;
  let timerInterval = null;
  let leaderboardInterval = null;
  let questionStartTime = null;
  let currentTimeLimit = 30;

  async function initSession() {
    try {
      const response = await fetch('/api/host/sessions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ quiz_id: QUIZ_ID })
      });

      const data = await response.json();

      if (data.status === 'success') {
        sessionId = data.data.id;
        gameCode = data.data.code;
        document.getElementById('gameCode').textContent = gameCode;
        document.getElementById('displayCode').textContent = gameCode;
        updateLeaderboard();
        startParticipantRefresh();
      }
    } catch (error) {
      console.error('Error:', error);
    }
  }

  async function updateLeaderboard() {
    if (!sessionId) return;

    try {
      const response = await fetch(`/api/leaderboard.php?session_id=${sessionId}`);
      const data = await response.json();

      if (data.status === 'success') {
        const leaderboard = data.data.leaderboard;
        renderLeaderboard(leaderboard);
      }
    } catch (error) {
      console.error('Error:', error);
    }
  }

  function renderLeaderboard(participants) {
    const container = document.getElementById('leaderboard');

    if (participants.length === 0) {
      container.innerHTML = '<div style="text-align:center;color:var(--muted);">Sin participantes</div>';
      return;
    }

    container.innerHTML = participants.slice(0, 10).map((p, idx) => {
      const rankClass = idx === 0 ? 'first' : idx === 1 ? 'second' : idx === 2 ? 'third' : '';
      return `
        <div class="leaderboard-item">
          <div class="rank-badge ${rankClass}">${idx + 1}</div>
          <div class="player-info">
            <div class="player-name">${escapeHtml(p.nickname)}</div>
            <div class="player-stats">${p.correct_count} ✓ | ${p.wrong_count} ✗</div>
          </div>
          <div class="player-score">${p.score}</div>
        </div>
      `;
    }).join('');
  }

  function startParticipantRefresh() {
    setInterval(() => {
      if (sessionId) {
        updateLeaderboard();
        updateParticipantCount();
      }
    }, 1000);
  }

  async function updateParticipantCount() {
    if (!sessionId) return;

    try {
      const response = await fetch(`/api/host/participants.php?session_id=${sessionId}`);
      const data = await response.json();

      if (data.status === 'success') {
        document.getElementById('participantCount').textContent = data.data.length;
      }
    } catch (error) {
      console.error('Error:', error);
    }
  }

  async function startGame() {
    try {
      await fetch(`/api/host/sessions.php?id=${sessionId}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ status: 'active' })
      });

      gameActive = true;
      document.getElementById('lobbyView').style.display = 'none';
      document.getElementById('gameView').style.display = 'flex';

      loadCurrentQuestion();
    } catch (error) {
      console.error('Error:', error);
    }
  }

  async function loadCurrentQuestion() {
    if (!sessionId || !gameActive) return;

    try {
      const response = await fetch(`/api/host/questions.php?session_id=${sessionId}&action=current`);
      const data = response.json();

      if ((await data).status === 'success') {
        const question = (await data).data;
        renderQuestion(question);
        startTimer(question.time_limit);
      }
    } catch (error) {
      console.error('Error:', error);
    }
  }

  function renderQuestion(question) {
    document.getElementById('questionText').textContent = question.question_text;
    currentTimeLimit = question.time_limit;

    const grid = document.getElementById('answersGrid');
    grid.innerHTML = question.options.map(opt => `
      <div class="answer-btn">${escapeHtml(opt.answer_text)}</div>
    `).join('');

    updateQuestionStats(question);
  }

  function updateQuestionStats(question) {
    const total = question.total_responses || 0;
    const correct = question.correct_responses || 0;
    const incorrect = total - correct;
    const percentage = total > 0 ? Math.round((correct / total) * 100) : 0;

    document.getElementById('respondedCount').textContent = total;
    document.getElementById('correctCount').textContent = correct;
    document.getElementById('incorrectCount').textContent = incorrect;
    document.getElementById('percentageCorrect').textContent = percentage + '%';
  }

  function startTimer(seconds) {
    let remaining = seconds;

    if (timerInterval) clearInterval(timerInterval);

    timerInterval = setInterval(() => {
      remaining--;
      document.getElementById('timerBadge').textContent = remaining;

      if (remaining <= 0) {
        clearInterval(timerInterval);
      }
    }, 1000);
  }

  async function nextQuestion() {
    try {
      await fetch(`/api/host/questions.php?session_id=${sessionId}&action=next`, {
        method: 'POST'
      });

      loadCurrentQuestion();
    } catch (error) {
      alert('Error al avanzar pregunta');
    }
  }

  async function finishGame() {
    try {
      await fetch(`/api/host/questions.php?session_id=${sessionId}&action=finish`, {
        method: 'POST'
      });

      gameActive = false;
      alert('✓ Juego terminado');
      window.location.href = '/anfitrion/dashboard.php';
    } catch (error) {
      alert('Error');
    }
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  document.addEventListener('DOMContentLoaded', initSession);
</script>

</body>
</html>
