
<?php
/**
 * ============================================================
 *  ChivoQuiz — Página Principal
 *  index.php
 *  
 *  Login con Google OAuth + Dashboard
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/config.php';

// Si el usuario ya está autenticado, redirigir al juego
if (isset($_SESSION['user_id'])) {
    header('Location: /game.php');
    exit;
}

// Generar estado CSRF para OAuth
if (!isset($_SESSION['oauth_state'])) {
    $_SESSION['oauth_state'] = bin2hex(random_bytes(32));
}

// Configuración de Google OAuth
$google_client_id = getenv('GOOGLE_CLIENT_ID') ?: $_ENV['GOOGLE_CLIENT_ID'] ?? 'YOUR_GOOGLE_CLIENT_ID';
$redirect_uri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') .
                $_SERVER['HTTP_HOST'] . '/auth/google-callback.php';

$oauth_url = sprintf(
    'https://accounts.google.com/o/oauth2/v2/auth?%s',
    http_build_query([
        'client_id' => $google_client_id,
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $_SESSION['oauth_state'],
        'access_type' => 'online',
        'prompt' => 'consent',
    ])
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Entrar</title>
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
      --border-col: rgba(200,241,53,.15);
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

    /* background pattern */
    body::before{
      content:'';
      position:fixed;
      inset:0;
      background-image:
        repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(13,31,45,.07) 39px,rgba(13,31,45,.07) 40px),
        repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(13,31,45,.07) 39px,rgba(13,31,45,.07) 40px);
      pointer-events:none;
      z-index:0;
    }

    .wrapper{
      position:relative;
      z-index:1;
      width:100%;
      max-width:460px;
    }

    /* floating chips above card */
    .chips{
      display:flex;
      gap:8px;
      flex-wrap:wrap;
      margin-bottom:1rem;
      justify-content:center;
    }

    .chip{
      background:var(--teal);
      color:var(--lime);
      font-family:'Space Grotesk',sans-serif;
      font-size:.7rem;
      font-weight:700;
      letter-spacing:.1em;
      text-transform:uppercase;
      padding:5px 12px;
      border-radius:100px;
    }

    /* main card */
    .card{
      background:var(--teal);
      border-radius:24px;
      overflow:hidden;
    }

    /* top strip — logo area */
    .card-top{
      background:var(--teal2);
      padding:2rem 2rem 0;
border-bottom: 2px solid rgb(2 207 225 / 20%);      display:flex;
      flex-direction:column;
      align-items:center;
      gap:1rem;
      padding-bottom:1.5rem;
    }

    /* logo block */
    .logo-wrap{
      width:170px;height:auto;
      border-radius:18px;
      display:flex;
      align-items:center;
      justify-content:center;
      overflow:hidden;
      position:relative;
    }

    /* corner notches on logo box */
    .logo-wrap::before,.logo-wrap::after{
      content:'';
      position:absolute;
      width:10px;height:10px;
      background:var(--teal2);
    }
    .logo-wrap::before{top:0;left:0;border-bottom-right-radius:8px}
    .logo-wrap::after{bottom:0;right:0;border-top-left-radius:8px}

    .logo-wrap img{
      width:80%;height:80%;
      object-fit:contain;
      position:relative;z-index:1;
    }

    .logo-fallback{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.6rem;
      color:var(--teal);
      position:relative;z-index:1;
    }

    .brand{
      font-family:'Unbounded',sans-serif;
      font-weight:900;
      font-size:1.8rem;
      color:var(--white);
      letter-spacing:-.02em;
    }

    .brand em{
      color:var(--lime);
      font-style:normal;
    }
 .tagline-badge{
      background:rgba(200,241,53,.1);
      border:1px solid rgba(200,241,53,.25);
      border-radius:8px;
      padding:6px 14px;
      font-size:.78rem;
      color:rgba(200,241,53,.8);
      font-weight:500;
      text-align:center;
    }
   

    /* body of card */
    .card-body{
      padding:1.75rem 2rem 2rem;
    }

    .card-body h2{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1.25rem;
      color:var(--white);
      line-height:1.3;
      margin-bottom:.4rem;
    }

    .card-body p{
      font-size:.875rem;
      color:var(--muted);
      line-height:1.6;
      margin-bottom:1.5rem;
    }

    /* score dots decoration */
    .score-dots{
      display:flex;
      gap:5px;
      margin-bottom:1.5rem;
    }

    .dot{
      width:10px;height:10px;
      border-radius:50%;
      background:var(--lime);
      opacity:.9;
    }
    .dot:nth-child(2){opacity:.5}
    .dot:nth-child(3){opacity:.25}
    .dot:nth-child(4){opacity:.1}

    /* Google button */
    .btn-google{
      display:flex;
      width:100%;
      align-items:center;
      justify-content:center;
      gap:12px;
      background:var(--lime);
      color:white;
      border:none;
      border-radius:14px;
      padding:16px 24px;
      font-family:'Space Grotesk',sans-serif;
      font-size:1rem;
      font-weight:700;
      cursor:pointer;
      letter-spacing:.01em;
      transition:transform .15s,background .15s;
      text-decoration:none;
      position:relative;
    }

    /* bottom shadow illusion (no box-shadow, use border trick) */
    .btn-wrap{
      position:relative;
    }

    .btn-shadow{
      position:absolute;
      inset:4px -4px -4px 4px;
      background:var(--lime-dark);
      border-radius:14px;
      z-index:0;
    }

    .btn-google{
      position:relative;
      z-index:1;
    }

    .btn-google:hover{
      transform:translate(2px,2px);
      background:#047d73;
    }

    .btn-google:active{
      transform:translate(4px,4px);
    }

    .google-icon{
      width:20px;height:20px;
      flex-shrink:0;
    }

    /* footer inside card */
    .card-footer{
      margin-top:1.25rem;
      font-size:.72rem;
      color:var(--muted);
      text-align:center;
      line-height:1.6;
    }

    .card-footer a{
      color:white;
      text-decoration:underline;
      text-underline-offset:3px;
    }

    /* bottom label */
    .below-card{
      margin-top:1.25rem;
      text-align:center;
      font-size:.72rem;
      color:rgba(13,31,45,.4);
      letter-spacing:.04em;
    }

    /* stats row between chips and card */
    .stats-row{
      display:flex;
      gap:1px;
      margin-bottom:1rem;
      background:rgba(13,31,45,.12);
      border-radius:12px;
      overflow:hidden;
    }

    .stat{
      flex:1;
      background:var(--white);
      padding:.7rem .5rem;
      text-align:center;
    }

    .stat-num{
      font-family:'Unbounded',sans-serif;
      font-weight:700;
      font-size:1rem;
      color:var(--teal);
      display:block;
    }

    .stat-lbl{
      font-size:.65rem;
      color:var(--muted);
      letter-spacing:.04em;
      text-transform:uppercase;
    }

    @media(max-width:420px){
      .card-top{padding:1.5rem 1.5rem 1.25rem}
      .card-body{padding:1.25rem 1.5rem 1.5rem}
      .brand{font-size:1.5rem}
    }
  </style>
</head>
<body>

<div class="wrapper">


 

  <div class="card">

    <div class="card-top">
      <div class="logo-wrap">
        <img src="/assets/img/chivo.png" alt="Logo ChivoQuiz"
             onerror="this.style.display='none';this.nextElementSibling.style.display='block';"/>
        <span class="logo-fallback" style="display:none;">CQ</span>
      </div>
    

    </div>

    <div class="card-body">
      <h2>¿Listo para jugar?</h2>
      <p>Un clic y estás dentro.</p>

      <div class="score-dots">
        <div class="dot"></div><div class="dot"></div>
        <div class="dot"></div><div class="dot"></div>
      </div>

      <div class="btn-wrap">
        <div class="btn-shadow"></div>
        <a href="<?php echo htmlspecialchars($oauth_url); ?>" class="btn-google">
          <svg class="google-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
          </svg>
          Continuar con Google
        </a>
      </div>

      <p class="card-footer">
        Al entrar aceptás los <a href="#">Términos</a> y la <a href="#">Privacidad</a> de ChivoQuiz.
      </p>
    </div>

  </div>

  <p class="below-card">© 2026 ChivoQuiz</p>

</div>

</body>
</html>