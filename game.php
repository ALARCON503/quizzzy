<?php
/**
 * ============================================================
 *  ChivoQuiz — Dashboard de Juegos
 *  game.php
 *  
 *  Lista de quizzes y opción de crear uno nuevo
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/config.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? '');
$user_avatar = htmlspecialchars($_SESSION['user_avatar'] ?? '');

// Actualizar último login
try {
    $db = db_pdo();
    $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user_id]);
} catch (PDOException $e) {
    // Silenciar error no crítico
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Dashboard</title>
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
      --mid:#0b4776;
      --muted:#6b8399;
      --white:#ffffff;
      --cyan:#02cfe1;
      --border-col: rgba(200,241,53,.15);
    }

    html,body{height:100%}

    body{
      font-family:'Space Grotesk',sans-serif;
      background:var(--cream);
      min-height:100dvh;
      display:flex;
      flex-direction:column;
    }

    /* Header */
    header{
      background:var(--teal);
      border-bottom:2px solid var(--cyan);
      padding:1.5rem 2rem;
      display:flex;
      justify-content:space-between;
      align-items:center;
    }

    .header-left{
      display:flex;
      align-items:center;
      gap:1rem;
    }

    .logo{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.5rem;
      color:var(--white);
    }

    .logo em{
      color:var(--lime);
      font-style:normal;
    }

    .header-right{
      display:flex;
      align-items:center;
      gap:1.5rem;
    }

    .user-profile{
      display:flex;
      align-items:center;
      gap:.7rem;
      background:rgba(255,255,255,.1);
      padding:.5rem 1rem;
      border-radius:20px;
      cursor:pointer;
      transition:background .2s;
    }

    .user-profile:hover{
      background:rgba(255,255,255,.15);
    }

    .user-avatar{
      width:32px;
      height:32px;
      border-radius:50%;
      background:var(--cyan);
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:700;
      color:var(--teal);
      font-size:.9rem;
      overflow:hidden;
    }

    .user-avatar img{
      width:100%;
      height:100%;
      object-fit:cover;
    }

    .user-name{
      color:var(--white);
      font-size:.9rem;
      font-weight:600;
    }

    .btn-logout{
      background:#ff4444;
      color:white;
      border:none;
      padding:.6rem 1.2rem;
      border-radius:8px;
      cursor:pointer;
      font-family:'Space Grotesk',sans-serif;
      font-weight:600;
      font-size:.85rem;
      transition:background .2s;
      text-decoration:none;
      display:inline-block;
    }

    .btn-logout:hover{
      background:#dd2222;
    }

    /* Main Content */
    main{
      flex:1;
      padding:2rem;
      max-width:1200px;
      margin:0 auto;
      width:100%;
    }

    .section-title{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.8rem;
      color:var(--teal);
      margin-bottom:2rem;
    }

    .quizzes-grid{
      display:grid;
      grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));
      gap:1.5rem;
      margin-bottom:3rem;
    }

    .quiz-card{
      background:var(--white);
      border-radius:16px;
      overflow:hidden;
      box-shadow:0 4px 12px rgba(13,31,45,.1);
      transition:transform .2s, box-shadow .2s;
      cursor:pointer;
    }

    .quiz-card:hover{
      transform:translateY(-4px);
      box-shadow:0 8px 20px rgba(13,31,45,.15);
    }

    .quiz-card-header{
      background:linear-gradient(135deg, var(--mid) 0%, var(--lime) 100%);
      padding:1.5rem;
      color:white;
      min-height:120px;
      display:flex;
      flex-direction:column;
      justify-content:flex-end;
    }

    .quiz-title{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.2rem;
      margin-bottom:.5rem;
    }

    .quiz-category{
      font-size:.8rem;
      opacity:.8;
    }

    .quiz-body{
      padding:1.5rem;
    }

    .quiz-stats{
      display:flex;
      gap:1rem;
      margin-bottom:1.5rem;
      font-size:.85rem;
    }

    .stat{
      flex:1;
      text-align:center;
      padding:.5rem;
      background:rgba(13,31,45,.05);
      border-radius:8px;
    }

    .stat-value{
      font-weight:700;
      color:var(--teal);
      font-size:1.2rem;
    }

    .stat-label{
      color:var(--muted);
      font-size:.7rem;
      text-transform:uppercase;
      letter-spacing:.05em;
    }

    .btn-play{
      width:100%;
      background:var(--cyan);
      color:var(--teal);
      border:none;
      padding:1rem;
      border-radius:8px;
      font-weight:700;
      cursor:pointer;
      transition:background .2s;
      font-family:'Space Grotesk',sans-serif;
    }

    .btn-play:hover{
      background:#02b0c8;
    }

    .empty-state{
      text-align:center;
      padding:3rem;
      color:var(--muted);
    }

    .empty-state h3{
      color:var(--teal);
      font-family:'Unbounded',sans-serif;
      font-size:1.5rem;
      margin-bottom:1rem;
    }

    @media(max-width:768px){
      header{
        flex-direction:column;
        gap:1rem;
        text-align:center;
      }

      .header-right{
        width:100%;
        justify-content:center;
      }

      main{
        padding:1.5rem;
      }

      .quizzes-grid{
        grid-template-columns:1fr;
      }
    }
  </style>
</head>
<body>

<header>
  <div class="header-left">
    <div class="logo">Chivo<em>Quiz</em></div>
  </div>
  <div class="header-right">
    <div class="user-profile">
      <div class="user-avatar">
        <?php if ($user_avatar): ?>
          <img src="<?php echo $user_avatar; ?>" alt="<?php echo $user_name; ?>"/>
        <?php else: ?>
          <?php echo strtoupper(substr($user_name, 0, 1)); ?>
        <?php endif; ?>
      </div>
      <span class="user-name"><?php echo $user_name; ?></span>
    </div>
    <a href="/auth/logout.php" class="btn-logout">Salir</a>
  </div>
</header>

<main>
  <h1 class="section-title">🎮 Quizzes Disponibles</h1>

  <div class="quizzes-grid" id="quizzesContainer">
    <!-- Los quizzes se cargarán aquí con JavaScript -->
  </div>

  <div class="empty-state" id="emptyState" style="display:none;">
    <h3>Sin quizzes disponibles</h3>
    <p>Vuelve pronto para jugar</p>
  </div>
</main>

<script>
  // Cargar quizzes al cargar la página
  async function loadQuizzes() {
    try {
      const response = await fetch('/api/quizzes.php', {
        method: 'GET',
        headers: {
          'Accept': 'application/json'
        }
      });

      const data = await response.json();

      if (data.status === 'success' && data.data && data.data.length > 0) {
        renderQuizzes(data.data);
      } else {
        document.getElementById('emptyState').style.display = 'block';
      }
    } catch (error) {
      console.error('Error al cargar quizzes:', error);
      document.getElementById('emptyState').style.display = 'block';
    }
  }

  function renderQuizzes(quizzes) {
    const container = document.getElementById('quizzesContainer');
    container.innerHTML = '';

    quizzes.forEach(quiz => {
      const card = document.createElement('div');
      card.className = 'quiz-card';
      card.innerHTML = `
        <div class="quiz-card-header">
          <div class="quiz-title">${escapeHtml(quiz.title)}</div>
          <div class="quiz-category">${quiz.category || 'General'}</div>
        </div>
        <div class="quiz-body">
          <div class="quiz-stats">
            <div class="stat">
              <div class="stat-value">${quiz.question_count || 0}</div>
              <div class="stat-label">Preguntas</div>
            </div>
            <div class="stat">
              <div class="stat-value">${quiz.plays_count || 0}</div>
              <div class="stat-label">Jugadas</div>
            </div>
            <div class="stat">
              <div class="stat-value">${quiz.rating ? quiz.rating.toFixed(1) : 'N/A'}</div>
              <div class="stat-label">Rating</div>
            </div>
          </div>
          <button class="btn-play" onclick="playQuiz(${quiz.id})">Jugar Ahora</button>
        </div>
      `;
      container.appendChild(card);
    });
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  function playQuiz(quizId) {
    // Redirigir a la página de juego
    window.location.href = `/player/quiz.php?id=${quizId}`;
  }

  // Cargar quizzes al cargar la página
  document.addEventListener('DOMContentLoaded', loadQuizzes);
</script>

</body>
</html>
    }

    /* Grilla fija encima del canvas */
    .grid-overlay{
      position:fixed;
      inset:0;
      z-index:1;
      pointer-events:none;
      background-image:
        repeating-linear-gradient(0deg,transparent,transparent 59px,rgba(255,255,255,.03) 59px,rgba(255,255,255,.03) 60px),
        repeating-linear-gradient(90deg,transparent,transparent 59px,rgba(255,255,255,.03) 59px,rgba(255,255,255,.03) 60px);
    }

    /* ══════════════════════════════════════
       HEADER
    ══════════════════════════════════════ */
    header{
      position:sticky;
      top:0;
      z-index:100;
      height:var(--header-h);
      background:rgba(13,31,45,.85);
      backdrop-filter:blur(16px);
      -webkit-backdrop-filter:blur(16px);
      border-bottom:1px solid rgba(2,207,225,.15);
      display:flex;
      align-items:center;
      padding:0 2rem;
      gap:1rem;
    }

    .header-logo{
      display:flex;
      align-items:center;
      gap:.75rem;
      text-decoration:none;
    }

    .header-logo-img{
      width:38px;height:38px;
      border-radius:10px;
      background:var(--teal2);
      border:1px solid rgba(2,207,225,.2);
      display:flex;
      align-items:center;
      justify-content:center;
      overflow:hidden;
      flex-shrink:0;
    }

    .header-logo-img img{
      width:80%;height:80%;
      object-fit:contain;
    }

    .header-logo-img .fallback{
      font-family:'Unbounded',sans-serif;
      font-size:.75rem;
      font-weight:900;
      color:var(--cyan);
    }

    .header-brand{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.15rem;
      color:var(--white);
      letter-spacing:-.02em;
    }

    .header-brand em{
      color:var(--cyan);
      font-style:normal;
    }

    .header-spacer{flex:1}

    .header-badge{
      display:flex;
      align-items:center;
      gap:.5rem;
      background:rgba(2,207,225,.08);
      border:1px solid rgba(2,207,225,.18);
      border-radius:100px;
      padding:6px 14px 6px 10px;
      font-size:.72rem;
      font-weight:700;
      color:var(--cyan);
      letter-spacing:.04em;
      text-transform:uppercase;
    }

    .badge-dot{
      width:7px;height:7px;
      border-radius:50%;
      background:var(--cyan);
      animation:pulse-dot 2s ease-in-out infinite;
    }

    @keyframes pulse-dot{
      0%,100%{opacity:1;transform:scale(1)}
      50%{opacity:.4;transform:scale(.7)}
    }

    .header-back{
      display:flex;
      align-items:center;
      gap:.4rem;
      font-size:.78rem;
      color:var(--muted);
      text-decoration:none;
      transition:color .15s;
      padding:6px 10px;
      border-radius:8px;
    }

    .header-back:hover{color:var(--white);background:rgba(255,255,255,.06)}

    /* ══════════════════════════════════════
       MAIN LAYOUT
    ══════════════════════════════════════ */
    main{
      position:relative;
      z-index:2;
      flex:1;
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      padding:3rem 1.5rem 4rem;
      gap:2.5rem;
    }

    /* ── Bloque de título ── */
    .hero{
      text-align:center;
      max-width:480px;
    }

    .hero-eyebrow{
      display:inline-flex;
      align-items:center;
      gap:.5rem;
      background:rgba(2,207,225,.08);
      border:1px solid rgba(2,207,225,.2);
      border-radius:100px;
      padding:5px 14px;
      font-size:.7rem;
      font-weight:700;
      color:var(--cyan);
      letter-spacing:.1em;
      text-transform:uppercase;
      margin-bottom:1.1rem;
    }

    .hero h1{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:clamp(1.6rem,4vw,2.4rem);
      color:var(--white);
      line-height:1.2;
      letter-spacing:-.03em;
      margin-bottom:.6rem;
    }

    .hero h1 em{
      color:var(--cyan);
      font-style:normal;
    }

    .hero p{
      font-size:.9rem;
      color:var(--muted);
      line-height:1.65;
    }

    /* ── Cards en fila ── */
    .cards-row{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:1.25rem;
      width:100%;
      max-width:720px;
    }

    /* wrapper con sombra 3d */
    .card-wrap{
      position:relative;
    }

    .card-shadow-host{
      position:absolute;
      inset:5px -5px -5px 5px;
      background:var(--host-dark);
      border-radius:22px;
      z-index:0;
    }

    .card-shadow-player{
      position:absolute;
      inset:5px -5px -5px 5px;
      background:var(--player-dark);
      border-radius:22px;
      z-index:0;
    }

    .role-card{
      position:relative;
      z-index:1;
      display:flex;
      flex-direction:column;
      border-radius:22px;
      padding:2rem 1.75rem 1.75rem;
      text-decoration:none;
      cursor:pointer;
      transition:transform .14s ease, filter .14s ease;
      overflow:hidden;
      min-height:340px;
    }

    .role-card:hover{
      transform:translate(3px,3px);
      filter:brightness(1.06);
    }

    .role-card:active{
      transform:translate(5px,5px);
    }

    .role-card:focus-visible{
      outline:3px solid var(--cyan);
      outline-offset:4px;
    }

    .card-host{
      background:var(--host-bg);
      border:1px solid var(--host-border);
    }

    .card-player{
      background:var(--player-bg);
      border:1px solid var(--player-border);
    }

    /* brillo decorativo de fondo de la card */
    .card-glow{
      position:absolute;
      top:-40px;right:-40px;
      width:160px;height:160px;
      border-radius:50%;
      opacity:.12;
      pointer-events:none;
    }

    .glow-host{background:radial-gradient(circle,var(--cyan) 0%,transparent 70%)}
    .glow-player{background:radial-gradient(circle,var(--yellow) 0%,transparent 70%)}

    /* tag */
    .card-tag{
      display:inline-flex;
      align-items:center;
      gap:.35rem;
      font-size:.62rem;
      font-weight:700;
      letter-spacing:.1em;
      text-transform:uppercase;
      padding:4px 10px;
      border-radius:100px;
      margin-bottom:1.25rem;
      align-self:flex-start;
    }

    .tag-host{
      background:rgba(2,207,225,.15);
      color:var(--cyan);
      border:1px solid rgba(2,207,225,.25);
    }

    .tag-player{
      background:rgba(249,168,37,.15);
      color:var(--yellow);
      border:1px solid rgba(249,168,37,.25);
    }

    /* SVG icon */
    .card-icon{
      width:56px;height:56px;
      border-radius:16px;
      display:flex;
      align-items:center;
      justify-content:center;
      margin-bottom:1.25rem;
    }

    .icon-host-bg{background:rgba(2,207,225,.12);border:1px solid rgba(2,207,225,.2)}
    .icon-player-bg{background:rgba(249,168,37,.12);border:1px solid rgba(249,168,37,.2)}

    .card-icon svg{
      width:28px;height:28px;
    }

    /* textos */
    .card-title{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.15rem;
      color:var(--white);
      margin-bottom:.5rem;
      line-height:1.2;
    }

    .card-desc{
      font-size:.8rem;
      color:rgba(255,255,255,.55);
      line-height:1.6;
      flex:1;
    }

    /* features list */
    .card-feats{
      list-style:none;
      margin-top:1.25rem;
      display:flex;
      flex-direction:column;
      gap:.45rem;
    }

    .card-feats li{
      display:flex;
      align-items:center;
      gap:.6rem;
      font-size:.75rem;
      color:rgba(255,255,255,.6);
    }

    .feat-check{
      width:16px;height:16px;
      flex-shrink:0;
    }

    /* botón al fondo de la card */
    .card-cta{
      margin-top:1.5rem;
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:10px 14px;
      border-radius:12px;
      font-size:.82rem;
      font-weight:700;
      color:var(--white);
      transition:gap .15s;
    }

    .cta-host{background:rgba(2,207,225,.18)}
    .cta-player{background:rgba(249,168,37,.18)}

    .role-card:hover .card-cta{gap:2rem}

    /* ── Stats strip ── */
    .stats-strip{
      display:flex;
      gap:1px;
      width:100%;
      max-width:720px;
      background:rgba(255,255,255,.05);
      border-radius:16px;
      overflow:hidden;
    }

    .stat-item{
      flex:1;
      padding:.9rem 1rem;
      text-align:center;
      background:rgba(255,255,255,.03);
    }

    .stat-num{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.1rem;
      color:var(--white);
      display:block;
    }

    .stat-lbl{
      font-size:.62rem;
      color:var(--muted);
      letter-spacing:.04em;
      text-transform:uppercase;
      margin-top:2px;
      display:block;
    }

    /* ── Footer ── */
    footer{
      position:relative;
      z-index:2;
      padding:1rem 2rem;
      border-top:1px solid rgba(255,255,255,.05);
      display:flex;
      align-items:center;
      justify-content:space-between;
      font-size:.7rem;
      color:rgba(107,131,153,.6);
    }

    footer a{color:rgba(107,131,153,.8);text-decoration:none}
    footer a:hover{color:var(--white)}

    /* Loading state */
    .role-card.loading{pointer-events:none;opacity:.7}

    /* ══════════════════════════════════════
       RESPONSIVE
    ══════════════════════════════════════ */
    @media(max-width:640px){
      header{padding:0 1.25rem}
      .header-badge{display:none}

      main{padding:2rem 1rem 3rem;gap:2rem}

      .cards-row{
        grid-template-columns:1fr;
        max-width:400px;
      }

      .role-card{min-height:auto;padding:1.5rem}

      .stats-strip{flex-wrap:wrap}
      .stat-item{flex:1 1 40%}

      footer{flex-direction:column;gap:.5rem;text-align:center}
    }

    @media(max-width:380px){
      .hero h1{font-size:1.4rem}
      .header-brand{font-size:1rem}
    }
  </style>
</head>
<body>

<!-- FONDO ANIMADO -->
<canvas id="bg-canvas"></canvas>
<div class="grid-overlay"></div>

<!-- HEADER -->
<header>
  <a href="index.php" class="header-logo">
    <div class="header-logo-img">
      <img src="/assets/img/chivo.png" alt="ChivoQuiz"
           onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"/>
      <span class="fallback" style="display:none;">CQ</span>
    </div>
    <span class="header-brand">Chivo<em>Quiz</em></span>
  </a>

  <div class="header-spacer"></div>

  <div class="header-badge">
    <span class="badge-dot"></span>
    En línea
  </div>

  <a href="index.php" class="header-back">
    <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
      <path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    Volver
  </a>
</header>

<!-- MAIN -->
<main>

  <!-- HERO -->
  <div class="hero">
    <div class="hero-eyebrow">
      <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
        <circle cx="6" cy="6" r="5" stroke="currentColor" stroke-width="1.5"/>
        <path d="M6 4v3.5M6 8.5v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
      Seleccioná tu rol
    </div>
    <h1>¿Cómo vas a<br/><em>jugar hoy?</em></h1>
    <p>Elegí si querés crear y controlar el quiz o simplemente entrar a competir con un código.</p>
  </div>

  <!-- CARDS LADO A LADO -->
  <div class="cards-row">

    <!-- ANFITRIÓN -->
    <div class="card-wrap">
      <div class="card-shadow-host"></div>
      <a href="anfitrion/inicio.php" class="role-card card-host" id="btn-host">
        <div class="card-glow glow-host"></div>

        <span class="card-tag tag-host">
          <svg width="8" height="8" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3.5" fill="currentColor"/></svg>
          Crear partida
        </span>

        <div class="card-icon icon-host-bg">
          <!-- Ícono anfitrión: corona / control -->
          <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M4 20h20M6 20l2-10 6 6 6-8 2 12" stroke="#02cfe1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="6" cy="10" r="2" fill="#02cfe1" opacity=".4"/>
            <circle cx="22" cy="8" r="2" fill="#02cfe1" opacity=".4"/>
            <circle cx="14" cy="14" r="2.5" fill="#02cfe1"/>
          </svg>
        </div>

        <div class="card-title">Soy Anfitrión</div>
        <div class="card-desc">Creá tu quiz, personalizá las rondas y controlás el ritmo de la partida en tiempo real.</div>

        <ul class="card-feats">
          <li>
            <svg class="feat-check" viewBox="0 0 16 16" fill="none">
              <circle cx="8" cy="8" r="7" fill="rgba(2,207,225,.15)"/>
              <path d="M5 8l2 2 4-4" stroke="#02cfe1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Panel de control en vivo
          </li>
          <li>
            <svg class="feat-check" viewBox="0 0 16 16" fill="none">
              <circle cx="8" cy="8" r="7" fill="rgba(2,207,225,.15)"/>
              <path d="M5 8l2 2 4-4" stroke="#02cfe1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Genera código de partida
          </li>
          <li>
            <svg class="feat-check" viewBox="0 0 16 16" fill="none">
              <circle cx="8" cy="8" r="7" fill="rgba(2,207,225,.15)"/>
              <path d="M5 8l2 2 4-4" stroke="#02cfe1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Estadísticas por jugador
          </li>
        </ul>

        <div class="card-cta cta-host">
          <span>Comenzar como anfitrión</span>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
      </a>
    </div>

    <!-- JUGADOR -->
    <div class="card-wrap">
      <div class="card-shadow-player"></div>
      <a href="player/inicio.php" class="role-card card-player" id="btn-player">
        <div class="card-glow glow-player"></div>

        <span class="card-tag tag-player">
          <svg width="8" height="8" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3.5" fill="currentColor"/></svg>
          Unirse a partida
        </span>

        <div class="card-icon icon-player-bg">
          <!-- Ícono jugador: rayo / velocidad -->
          <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M16 3L6 16h8l-2 9 12-14h-8l2-8z" fill="#f9a825" opacity=".25"/>
            <path d="M16 3L6 16h8l-2 9 12-14h-8l2-8z" stroke="#f9a825" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>

        <div class="card-title">Soy Jugador</div>
        <div class="card-desc">Ingresá el código de la partida y competí en tiempo real contra otros jugadores.</div>

        <ul class="card-feats">
          <li>
            <svg class="feat-check" viewBox="0 0 16 16" fill="none">
              <circle cx="8" cy="8" r="7" fill="rgba(249,168,37,.15)"/>
              <path d="M5 8l2 2 4-4" stroke="#f9a825" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Entrás con código de 6 dígitos
          </li>
          <li>
            <svg class="feat-check" viewBox="0 0 16 16" fill="none">
              <circle cx="8" cy="8" r="7" fill="rgba(249,168,37,.15)"/>
              <path d="M5 8l2 2 4-4" stroke="#f9a825" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Ranking y puntuación en vivo
          </li>
          <li>
            <svg class="feat-check" viewBox="0 0 16 16" fill="none">
              <circle cx="8" cy="8" r="7" fill="rgba(249,168,37,.15)"/>
              <path d="M5 8l2 2 4-4" stroke="#f9a825" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Sin cuenta — solo tu nickname
          </li>
        </ul>

        <div class="card-cta cta-player">
          <span>Entrar como jugador</span>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
      </a>
    </div>

  </div>

  <!-- STATS -->
  <div class="stats-strip">
    <div class="stat-item">
      <span class="stat-num">12k+</span>
      <span class="stat-lbl">Partidas jugadas</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">480+</span>
      <span class="stat-lbl">Quizzes creados</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">98%</span>
      <span class="stat-lbl">Disponibilidad</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">&lt;200ms</span>
      <span class="stat-lbl">Latencia en vivo</span>
    </div>
  </div>

</main>

<!-- FOOTER -->
<footer>
  <span>© 2026 ChivoQuiz — Todos los derechos reservados</span>
  <span>
    <a href="#">Términos</a> &nbsp;·&nbsp;
    <a href="#">Privacidad</a> &nbsp;·&nbsp;
    <a href="#">Soporte</a>
  </span>
</footer>

<!-- CANVAS ANIMATION -->
<script>
(function(){
  const canvas = document.getElementById('bg-canvas');
  const ctx    = canvas.getContext('2d');
  let W, H, particles;

  const CONFIG = {
    count      : 55,
    minR       : 1,
    maxR       : 3,
    speed      : 0.28,
    lineMaxDist: 140,
    colors     : ['rgba(2,207,225,', 'rgba(4,81,143,', 'rgba(249,168,37,'],
  };

  function resize(){
    W = canvas.width  = window.innerWidth;
    H = canvas.height = window.innerHeight;
    initParticles();
  }

  function rand(a,b){ return a + Math.random()*(b-a); }

  function initParticles(){
    particles = Array.from({length: CONFIG.count}, () => ({
      x  : rand(0, W),
      y  : rand(0, H),
      r  : rand(CONFIG.minR, CONFIG.maxR),
      vx : rand(-CONFIG.speed, CONFIG.speed),
      vy : rand(-CONFIG.speed, CONFIG.speed),
      ci : Math.floor(Math.random() * CONFIG.colors.length),
      op : rand(.25, .7),
    }));
  }

  function draw(){
    ctx.clearRect(0, 0, W, H);

    // Líneas entre partículas cercanas
    for(let i=0; i<particles.length; i++){
      for(let j=i+1; j<particles.length; j++){
        const a = particles[i], b = particles[j];
        const dx = a.x-b.x, dy = a.y-b.y;
        const dist = Math.sqrt(dx*dx+dy*dy);
        if(dist < CONFIG.lineMaxDist){
          const alpha = (1 - dist/CONFIG.lineMaxDist) * 0.18;
          ctx.beginPath();
          ctx.moveTo(a.x, a.y);
          ctx.lineTo(b.x, b.y);
          ctx.strokeStyle = CONFIG.colors[a.ci] + alpha + ')';
          ctx.lineWidth   = 0.7;
          ctx.stroke();
        }
      }
    }

    // Partículas
    particles.forEach(p => {
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI*2);
      ctx.fillStyle = CONFIG.colors[p.ci] + p.op + ')';
      ctx.fill();

      // Mover
      p.x += p.vx;
      p.y += p.vy;

      // Rebotar suavemente
      if(p.x < -10)  p.x = W+10;
      if(p.x > W+10) p.x = -10;
      if(p.y < -10)  p.y = H+10;
      if(p.y > H+10) p.y = -10;
    });

    requestAnimationFrame(draw);
  }

  window.addEventListener('resize', resize);
  resize();
  draw();

  // Paralax suave con el mouse
  let mx=0, my=0;
  window.addEventListener('mousemove', e => {
    mx = (e.clientX/W - .5) * .4;
    my = (e.clientY/H - .5) * .4;
    particles.forEach(p => {
      p.vx += mx * 0.001;
      p.vy += my * 0.001;
      // limita velocidad
      const spd = Math.sqrt(p.vx*p.vx+p.vy*p.vy);
      if(spd > CONFIG.speed*3){
        p.vx = (p.vx/spd)*CONFIG.speed*3;
        p.vy = (p.vy/spd)*CONFIG.speed*3;
      }
    });
  });
})();

// Feedback loading
document.querySelectorAll('.role-card').forEach(card => {
  card.addEventListener('click', function(){
    this.classList.add('loading');
  });
});

window.addEventListener('pageshow', () => {
  document.querySelectorAll('.role-card').forEach(c => c.classList.remove('loading'));
});
</script>

</body>
</html>