<?php
/**
 * ============================================================
 *  ChivoQuiz — Interfaz de Juego (Jugador)
 *  player/quiz.php?id=123
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

$quiz_id = (int) ($_GET['id'] ?? 0);
if (!$quiz_id) {
    die('Quiz ID es requerido');
}

$user_id = (int) $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? '');

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Jugando</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Unbounded:wght@700;900&display=swap" rel="stylesheet"/>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

    :root{
      --lime:#04518f;
      --lime-dark:#022b4c;
      --teal:#0d1f2d;
      --teal2:#162a3a;
      --cream:#faf7f0;
      --muted:#6b8399;
      --white:#ffffff;
      --cyan:#02cfe1;
      --correct:#34A853;
      --wrong:#ff4444;
      --border-col: rgba(200,241,53,.15);
    }

    html,body{height:100%}

    body{
      font-family:'Space Grotesk',sans-serif;
      background:var(--teal);
      min-height:100dvh;
      display:flex;
      flex-direction:column;
      overflow-x:hidden;
    }

    /* Header del juego */
    header{
      background:var(--teal2);
      border-bottom:2px solid var(--cyan);
      padding:1rem 2rem;
      display:flex;
      justify-content:space-between;
      align-items:center;
      color:var(--white);
    }

    .quiz-title{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.3rem;
    }

    .timer{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.2rem;
      color:var(--cyan);
    }

    .timer.warning{
      color:#f9a825;
    }

    .timer.critical{
      color:var(--wrong);
    }

    .user-score{
      font-size:1rem;
      color:var(--cyan);
    }

    /* Contenedor principal */
    main{
      flex:1;
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      padding:2rem;
    }

    .game-container{
      width:100%;
      max-width:800px;
    }

    /* Pregunta */
    .question-box{
      background:var(--white);
      border-radius:16px;
      padding:2rem;
      margin-bottom:2rem;
      box-shadow:0 8px 24px rgba(13,31,45,.15);
    }

    .question-number{
      font-size:.9rem;
      color:var(--muted);
      text-transform:uppercase;
      letter-spacing:.1em;
      margin-bottom:.5rem;
    }

    .question-text{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.8rem;
      color:var(--teal);
      line-height:1.3;
      margin-bottom:1.5rem;
    }

    /* Opciones de respuesta */
    .options-grid{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:1rem;
    }

    .option{
      background:var(--cream);
      border:2px solid var(--border-col);
      border-radius:12px;
      padding:1.5rem;
      cursor:pointer;
      transition:all .2s;
      font-weight:600;
      text-align:center;
      user-select:none;
    }

    .option:hover:not(:disabled){
      background:var(--teal);
      color:var(--white);
      transform:translateY(-2px);
      box-shadow:0 4px 12px rgba(13,31,45,.2);
    }

    .option:disabled{
      cursor:not-allowed;
    }

    .option.selected{
      background:var(--cyan);
      color:var(--teal);
      border-color:var(--cyan);
    }

    .option.correct{
      background:var(--correct);
      color:white;
      border-color:var(--correct);
    }

    .option.wrong{
      background:var(--wrong);
      color:white;
      border-color:var(--wrong);
    }

    /* Barra de progreso */
    .progress-bar{
      height:8px;
      background:rgba(255,255,255,.1);
      border-radius:4px;
      overflow:hidden;
      margin-bottom:2rem;
    }

    .progress-fill{
      height:100%;
      background:var(--cyan);
      transition:width .3s ease;
    }

    /* Estado de carga */
    .loading{
      text-align:center;
      color:var(--white);
      padding:2rem;
    }

    .loading-spinner{
      width:40px;
      height:40px;
      border:4px solid rgba(255,255,255,.2);
      border-top-color:var(--cyan);
      border-radius:50%;
      animation:spin 1s linear infinite;
      margin:0 auto 1rem;
    }

    @keyframes spin{
      to{transform:rotate(360deg)}
    }

    /* Fin del juego */
    .game-over{
      text-align:center;
      color:var(--white);
    }

    .final-score{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:4rem;
      color:var(--cyan);
      margin:1rem 0;
    }

    .btn-back{
      background:var(--cyan);
      color:var(--teal);
      border:none;
      padding:1rem 2rem;
      border-radius:8px;
      font-weight:700;
      cursor:pointer;
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      margin-top:2rem;
      transition:background .2s;
    }

    .btn-back:hover{
      background:#02b0c8;
    }

    @media(max-width:768px){
      .options-grid{
        grid-template-columns:1fr;
      }

      .question-text{
        font-size:1.4rem;
      }

      header{
        flex-wrap:wrap;
        gap:1rem;
      }
    }
  </style>
</head>
<body>

<header>
  <div class="quiz-title" id="quizTitle">Cargando...</div>
  <div class="timer" id="timer">30</div>
  <div class="user-score" id="userScore">Puntuación: 0</div>
</header>

<main>
  <div class="game-container">
    
    <div class="progress-bar">
      <div class="progress-fill" id="progressFill"></div>
    </div>

    <div id="gameContent">
      <div class="loading">
        <div class="loading-spinner"></div>
        <p>Cargando pregunta...</p>
      </div>
    </div>

  </div>
</main>

<script>
  let currentQuiz = null;
  let currentQuestionIndex = 0;
  let currentQuestion = null;
  let userScore = 0;
  let gameActive = true;
  let questionStartTime = 0;
  let timerInterval = null;
  let timeRemaining = 30;

  const QUESTION_TIME = 30; // segundos

  async function loadQuiz() {
    try {
      const response = await fetch(`/api/quiz-detail.php?id=<?php echo $quiz_id; ?>`);
      const data = await response.json();

      if (data.status === 'success') {
        currentQuiz = data.data;
        renderQuestion();
      } else {
        showError('No se pudo cargar el quiz');
      }
    } catch (error) {
      console.error('Error:', error);
      showError('Error al cargar el quiz');
    }
  }

  function renderQuestion() {
    if (!currentQuiz || currentQuestionIndex >= currentQuiz.questions.length) {
      showGameOver();
      return;
    }

    currentQuestion = currentQuiz.questions[currentQuestionIndex];
    questionStartTime = Date.now();
    timeRemaining = QUESTION_TIME;

    // Actualizar título
    document.getElementById('quizTitle').textContent = currentQuiz.quiz.title;

    // Actualizar progreso
    const progress = ((currentQuestionIndex + 1) / currentQuiz.questions.length) * 100;
    document.getElementById('progressFill').style.width = progress + '%';

    // Renderizar pregunta
    let html = `
      <div class="question-box">
        <div class="question-number">Pregunta ${currentQuestionIndex + 1} de ${currentQuiz.questions.length}</div>
        <div class="question-text">${escapeHtml(currentQuestion.question_text)}</div>
        <div class="options-grid" id="optionsGrid">
    `;

    currentQuestion.options.forEach((option, index) => {
      html += `
        <button class="option" onclick="selectAnswer(${option.id}, ${index})">
          ${escapeHtml(option.answer_text)}
        </button>
      `;
    });

    html += '</div></div>';

    document.getElementById('gameContent').innerHTML = html;
    startTimer();
  }

  function startTimer() {
    if (timerInterval) clearInterval(timerInterval);

    timerInterval = setInterval(() => {
      timeRemaining--;

      const timerEl = document.getElementById('timer');
      timerEl.textContent = timeRemaining;
      timerEl.classList.remove('warning', 'critical');

      if (timeRemaining <= 5) {
        timerEl.classList.add('critical');
      } else if (timeRemaining <= 10) {
        timerEl.classList.add('warning');
      }

      if (timeRemaining <= 0) {
        nextQuestion();
      }
    }, 1000);
  }

  async function selectAnswer(optionId, optionIndex) {
    if (!gameActive) return;

    gameActive = false;
    clearInterval(timerInterval);

    const responseTime = Date.now() - questionStartTime;

    // Mostrar respuesta correcta
    const buttons = document.querySelectorAll('.option');
    buttons.forEach(btn => btn.disabled = true);
    buttons[optionIndex].classList.add('selected');

    // Verificar si es correcta
    const isCorrect = currentQuestion.options[optionIndex].is_correct;

    if (isCorrect) {
      buttons[optionIndex].classList.add('correct');
      // Calcular puntos basado en tiempo
      const points = Math.max(0, 100 - Math.floor(responseTime / 100));
      userScore += points;
    } else {
      buttons[optionIndex].classList.add('wrong');
      // Mostrar respuesta correcta
      const correctIndex = currentQuestion.options.findIndex(o => o.is_correct);
      if (correctIndex >= 0) {
        buttons[correctIndex].classList.add('correct');
      }
    }

    document.getElementById('userScore').textContent = `Puntuación: ${userScore}`;

    // Esperar 2 segundos antes de siguiente pregunta
    await new Promise(resolve => setTimeout(resolve, 2000));
    nextQuestion();
  }

  function nextQuestion() {
    currentQuestionIndex++;
    gameActive = true;
    renderQuestion();
  }

  function showGameOver() {
    let html = `
      <div class="game-over">
        <h2>¡Juego Terminado!</h2>
        <div class="final-score">${userScore}</div>
        <p>Completaste ${currentQuiz.questions.length} preguntas</p>
        <button class="btn-back" onclick="goBack()">Volver al Dashboard</button>
      </div>
    `;
    document.getElementById('gameContent').innerHTML = html;
  }

  function showError(message) {
    document.getElementById('gameContent').innerHTML = `
      <div class="game-over">
        <h2>⚠️ ${message}</h2>
        <button class="btn-back" onclick="goBack()">Volver al Dashboard</button>
      </div>
    `;
  }

  function goBack() {
    window.location.href = '/game.php';
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Cargar quiz al iniciar
  document.addEventListener('DOMContentLoaded', loadQuiz);

  // Advertencia si cierra la pestaña
  window.addEventListener('beforeunload', (e) => {
    if (gameActive && currentQuiz) {
      e.preventDefault();
      e.returnValue = '';
    }
  });
</script>

</body>
</html>
