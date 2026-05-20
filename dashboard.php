<?php
/**
 * ============================================================
 *  ChivoQuiz — Dashboard del Anfitrión
 *  anfitrion/dashboard.php
 *  
 *  Ver quizzes creados, crear nuevos, iniciar juegos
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
$user_name = htmlspecialchars($_SESSION['user_name'] ?? '');
$user_avatar = htmlspecialchars($_SESSION['user_avatar'] ?? '');

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Dashboard Anfitrión</title>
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
      --wrong:#EA4335;
    }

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
      color:var(--white);
    }

    .logo{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.5rem;
    }

    .logo em{
      color:var(--cyan);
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
    }

    .avatar{
      width:32px;
      height:32px;
      border-radius:50%;
      background:var(--cyan);
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:700;
      color:var(--teal);
      overflow:hidden;
    }

    .avatar img{
      width:100%;
      height:100%;
      object-fit:cover;
    }

    .btn-logout{
      background:#ff4444;
      color:white;
      border:none;
      padding:.6rem 1.2rem;
      border-radius:8px;
      cursor:pointer;
      font-weight:600;
      font-size:.85rem;
      text-decoration:none;
      display:inline-block;
      transition:background .2s;
    }

    .btn-logout:hover{
      background:#dd2222;
    }

    /* Main */
    main{
      flex:1;
      padding:2rem;
      max-width:1400px;
      margin:0 auto;
      width:100%;
    }

    .top-section{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:2rem;
    }

    .section-title{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:2rem;
      color:var(--teal);
    }

    .btn-primary{
      background:var(--cyan);
      color:var(--teal);
      border:none;
      padding:1rem 2rem;
      border-radius:10px;
      font-weight:700;
      cursor:pointer;
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      transition:background .2s;
    }

    .btn-primary:hover{
      background:#02b0c8;
    }

    /* Tabs */
    .tabs{
      display:flex;
      gap:1rem;
      margin-bottom:2rem;
      border-bottom:2px solid #eee;
    }

    .tab-btn{
      padding:1rem 1.5rem;
      background:transparent;
      border:none;
      border-bottom:3px solid transparent;
      font-weight:600;
      cursor:pointer;
      color:var(--muted);
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      transition:all .2s;
    }

    .tab-btn.active{
      border-bottom-color:var(--cyan);
      color:var(--cyan);
    }

    /* Grid de quizzes */
    .quizzes-grid{
      display:grid;
      grid-template-columns:repeat(auto-fill, minmax(300px, 1fr));
      gap:1.5rem;
    }

    .quiz-card{
      background:var(--white);
      border-radius:16px;
      overflow:hidden;
      box-shadow:0 4px 12px rgba(13,31,45,.1);
      transition:transform .2s;
      cursor:pointer;
    }

    .quiz-card:hover{
      transform:translateY(-4px);
    }

    .quiz-card-header{
      background:linear-gradient(135deg, var(--lime) 0%, var(--cyan) 100%);
      padding:1.5rem;
      color:white;
      min-height:100px;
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

    .quiz-status{
      font-size:.8rem;
      opacity:.8;
      text-transform:uppercase;
      letter-spacing:.05em;
    }

    .quiz-body{
      padding:1.5rem;
    }

    .quiz-stats{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:1rem;
      margin-bottom:1.5rem;
    }

    .stat{
      background:#f5f5f5;
      padding:1rem;
      border-radius:8px;
      text-align:center;
    }

    .stat-value{
      font-weight:700;
      color:var(--teal);
      font-size:1.5rem;
      display:block;
    }

    .stat-label{
      font-size:.8rem;
      color:var(--muted);
      text-transform:uppercase;
      letter-spacing:.05em;
      margin-top:.25rem;
    }

    .quiz-actions{
      display:flex;
      gap:.5rem;
    }

    .btn-small{
      flex:1;
      padding:.7rem;
      border:none;
      border-radius:6px;
      font-weight:600;
      cursor:pointer;
      font-size:.85rem;
      font-family:'Space Grotesk',sans-serif;
      transition:opacity .2s;
    }

    .btn-play{
      background:var(--correct);
      color:white;
    }

    .btn-edit{
      background:var(--cyan);
      color:var(--teal);
    }

    .btn-delete{
      background:#ff6b6b;
      color:white;
    }

    .btn-small:hover{
      opacity:.8;
    }

    /* Modal */
    .modal{
      display:none;
      position:fixed;
      inset:0;
      background:rgba(0,0,0,.5);
      z-index:1000;
      align-items:center;
      justify-content:center;
    }

    .modal.active{
      display:flex;
    }

    .modal-content{
      background:white;
      border-radius:16px;
      padding:2rem;
      max-width:500px;
      width:90%;
      box-shadow:0 10px 40px rgba(0,0,0,.2);
    }

    .modal-title{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.5rem;
      color:var(--teal);
      margin-bottom:1.5rem;
    }

    .form-group{
      margin-bottom:1.5rem;
    }

    .form-label{
      display:block;
      margin-bottom:.5rem;
      font-weight:600;
      color:var(--teal);
    }

    .form-input{
      width:100%;
      padding:.8rem;
      border:2px solid #e0e0e0;
      border-radius:8px;
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      transition:border-color .2s;
    }

    .form-input:focus{
      outline:none;
      border-color:var(--cyan);
    }

    .modal-actions{
      display:flex;
      gap:1rem;
      margin-top:2rem;
    }

    .btn{
      flex:1;
      padding:1rem;
      border:none;
      border-radius:8px;
      font-weight:700;
      cursor:pointer;
      font-family:'Space Grotesk',sans-serif;
    }

    .btn-confirm{
      background:var(--cyan);
      color:var(--teal);
    }

    .btn-cancel{
      background:#f0f0f0;
      color:var(--teal);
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
      .top-section{
        flex-direction:column;
        gap:1rem;
        align-items:flex-start;
      }

      .quizzes-grid{
        grid-template-columns:1fr;
      }

      header{
        flex-direction:column;
        gap:1rem;
      }
    }
  </style>
</head>
<body>

<header>
  <div class="logo">Chivo<em>Quiz</em> 🎮</div>
  <div class="header-right">
    <div class="user-profile">
      <div class="avatar">
        <?php if ($user_avatar): ?>
          <img src="<?php echo $user_avatar; ?>" alt=""/>
        <?php else: ?>
          <?php echo strtoupper(substr($user_name, 0, 1)); ?>
        <?php endif; ?>
      </div>
      <span><?php echo $user_name; ?></span>
    </div>
    <a href="/auth/logout.php" class="btn-logout">Salir</a>
  </div>
</header>

<main>

  <div class="top-section">
    <h1 class="section-title">📚 Mis Quizzes</h1>
    <button class="btn-primary" onclick="openCreateModal()">+ Crear Quiz</button>
  </div>

  <div class="tabs">
    <button class="tab-btn active" onclick="switchTab('all')">Todos</button>
    <button class="tab-btn" onclick="switchTab('published')">Publicados</button>
    <button class="tab-btn" onclick="switchTab('drafts')">Borradores</button>
  </div>

  <div class="quizzes-grid" id="quizzesContainer">
    <div class="empty-state">
      <h3>Cargando...</h3>
    </div>
  </div>

</main>

<!-- Modal Crear Quiz -->
<div class="modal" id="createModal">
  <div class="modal-content">
    <h2 class="modal-title">Crear Nuevo Quiz</h2>
    
    <div class="form-group">
      <label class="form-label">Título del Quiz</label>
      <input type="text" class="form-input" id="quizTitle" placeholder="Ej: Geografía Mundial">
    </div>

    <div class="form-group">
      <label class="form-label">Descripción (opcional)</label>
      <input type="text" class="form-input" id="quizDescription" placeholder="Ej: Preguntas sobre capitales...">
    </div>

    <div class="form-group">
      <label class="form-label">
        <input type="checkbox" id="isPublic" checked> Público (otros pueden ver)
      </label>
    </div>

    <div class="modal-actions">
      <button class="btn btn-confirm" onclick="createQuiz()">Crear</button>
      <button class="btn btn-cancel" onclick="closeCreateModal()">Cancelar</button>
    </div>
  </div>
</div>

<script>
  let currentTab = 'all';
  let quizzes = [];

  async function loadQuizzes() {
    try {
      const response = await fetch('/api/host/quizzes.php');
      const data = await response.json();

      if (data.status === 'success') {
        quizzes = data.data || [];
        renderQuizzes();
      }
    } catch (error) {
      console.error('Error:', error);
    }
  }

  function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    renderQuizzes();
  }

  function renderQuizzes() {
    const container = document.getElementById('quizzesContainer');

    let filtered = quizzes;
    if (currentTab === 'published') {
      filtered = quizzes.filter(q => q.is_published);
    } else if (currentTab === 'drafts') {
      filtered = quizzes.filter(q => !q.is_published);
    }

    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="empty-state" style="grid-column:1/-1;">
          <h3>📭 Sin quizzes</h3>
          <p>Crea tu primer quiz haciendo clic en "+ Crear Quiz"</p>
        </div>
      `;
      return;
    }

    container.innerHTML = filtered.map(q => `
      <div class="quiz-card">
        <div class="quiz-card-header">
          <div class="quiz-title">${escapeHtml(q.title)}</div>
          <div class="quiz-status">${q.is_published ? '✓ Publicado' : '✏️ Borrador'}</div>
        </div>
        <div class="quiz-body">
          <div class="quiz-stats">
            <div class="stat">
              <span class="stat-value">${q.question_count || 0}</span>
              <span class="stat-label">Preguntas</span>
            </div>
            <div class="stat">
              <span class="stat-value">${q.play_count || 0}</span>
              <span class="stat-label">Jugadas</span>
            </div>
          </div>

          <div class="quiz-actions">
            <button class="btn-small btn-play" onclick="playQuiz(${q.id})">▶ Jugar</button>
            <button class="btn-small btn-edit" onclick="editQuiz(${q.id})">✏️ Editar</button>
            <button class="btn-small btn-delete" onclick="deleteQuiz(${q.id})">🗑️ Borrar</button>
          </div>
        </div>
      </div>
    `).join('');
  }

  function openCreateModal() {
    document.getElementById('createModal').classList.add('active');
  }

  function closeCreateModal() {
    document.getElementById('createModal').classList.remove('active');
  }

  async function createQuiz() {
    const title = document.getElementById('quizTitle').value.trim();
    const description = document.getElementById('quizDescription').value.trim();
    const isPublic = document.getElementById('isPublic').checked ? 1 : 0;

    if (!title || title.length < 3) {
      alert('Título debe tener mínimo 3 caracteres');
      return;
    }

    try {
      const response = await fetch('/api/host/quizzes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, description, is_public: isPublic })
      });

      const data = await response.json();

      if (data.status === 'success') {
        closeCreateModal();
        document.getElementById('quizTitle').value = '';
        document.getElementById('quizDescription').value = '';
        loadQuizzes();
        alert('✓ Quiz creado. Ahora agrega preguntas.');
      } else {
        alert('Error: ' + data.message);
      }
    } catch (error) {
      alert('Error al crear quiz');
    }
  }

  function playQuiz(quizId) {
    window.location.href = `/anfitrion/play.php?quiz_id=${quizId}`;
  }

  function editQuiz(quizId) {
    window.location.href = `/anfitrion/editor.php?quiz_id=${quizId}`;
  }

  async function deleteQuiz(quizId) {
    if (!confirm('¿Eliminar este quiz?')) return;

    try {
      const response = await fetch(`/api/host/quizzes.php?id=${quizId}`, {
        method: 'DELETE'
      });

      if (response.ok) {
        loadQuizzes();
      }
    } catch (error) {
      alert('Error al eliminar');
    }
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  document.addEventListener('DOMContentLoaded', loadQuizzes);
</script>

</body>
</html>
