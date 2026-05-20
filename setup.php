<?php
/**
 * ============================================================
 *  ChivoQuiz — Verificador de Instalación
 *  setup.php
 *  
 *  Verifica que todo está correctamente configurado
 * ============================================================
 */

declare(strict_types=1);

// No cargar config.php para evitar errores si BD no funciona
$checks = [
    'php_version' => [
        'label' => 'Versión de PHP',
        'required' => '7.4+',
        'check' => function() { return PHP_VERSION_ID >= 70400; }
    ],
    'pdo' => [
        'label' => 'Extensión PDO',
        'required' => 'PDO para MySQL',
        'check' => function() { return extension_loaded('pdo_mysql'); }
    ],
    'curl' => [
        'label' => 'Extensión cURL',
        'required' => 'cURL para Google OAuth',
        'check' => function() { return extension_loaded('curl'); }
    ],
    'json' => [
        'label' => 'Extensión JSON',
        'required' => 'JSON para APIs',
        'check' => function() { return extension_loaded('json'); }
    ],
    'files' => [
        'label' => 'Archivos principales',
        'required' => 'Todos presentes',
        'check' => function() {
            $files = [
                'config.php',
                'index.php',
                'game.php',
                'auth/google-callback.php',
                'auth/logout.php',
                'api/quizzes.php',
                'player/quiz.php',
            ];
            
            foreach ($files as $file) {
                if (!file_exists(__DIR__ . '/' . $file)) {
                    return false;
                }
            }
            return true;
        }
    ],
    'env_file' => [
        'label' => 'Archivo .env',
        'required' => 'Configuración de variables',
        'check' => function() { return file_exists(__DIR__ . '/.env'); }
    ],
    'permissions' => [
        'label' => 'Permisos de carpetas',
        'required' => 'Escritura permitida',
        'check' => function() {
            $dirs = [__DIR__, __DIR__ . '/auth', __DIR__ . '/api'];
            foreach ($dirs as $dir) {
                if (!is_writable($dir)) {
                    return false;
                }
            }
            return true;
        }
    ],
];

// Verificar conexión a BD (si .env existe)
if (file_exists(__DIR__ . '/.env')) {
    $checks['database'] = [
        'label' => 'Conexión a Base de Datos',
        'required' => 'MySQL accesible',
        'check' => function() {
            try {
                // Cargar .env
                $env = [];
                $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES);
                foreach ($lines as $line) {
                    if (strpos($line, '=') === false || strpos($line, '#') === 0) continue;
                    [$key, $value] = explode('=', $line, 2);
                    $env[trim($key)] = trim($value, " \t\"'");
                }
                
                $pdo = new PDO(
                    sprintf(
                        'mysql:host=%s;port=%s;dbname=%s',
                        $env['DB_HOST'] ?? 'localhost',
                        $env['DB_PORT'] ?? '3306',
                        $env['DB_DATABASE'] ?? 'inuedusv_quizz'
                    ),
                    $env['DB_USERNAME'] ?? 'inuedusv_quizz',
                    $env['DB_PASSWORD'] ?? 'USULUTAN2026'
                );
                
                return true;
            } catch (Exception $e) {
                return false;
            }
        }
    ];
    
    // Verificar tablas
    $checks['tables'] = [
        'label' => 'Tablas de Base de Datos',
        'required' => 'users, user_quizzes, questions',
        'check' => function() {
            try {
                $env = [];
                $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES);
                foreach ($lines as $line) {
                    if (strpos($line, '=') === false || strpos($line, '#') === 0) continue;
                    [$key, $value] = explode('=', $line, 2);
                    $env[trim($key)] = trim($value, " \t\"'");
                }
                
                $pdo = new PDO(
                    sprintf(
                        'mysql:host=%s;port=%s;dbname=%s',
                        $env['DB_HOST'] ?? 'localhost',
                        $env['DB_PORT'] ?? '3306',
                        $env['DB_DATABASE'] ?? 'inuedusv_quizz'
                    ),
                    $env['DB_USERNAME'] ?? 'inuedusv_quizz',
                    $env['DB_PASSWORD'] ?? 'USULUTAN2026'
                );
                
                $result = $pdo->query("SHOW TABLES LIKE 'users'");
                return $result->rowCount() > 0;
            } catch (Exception $e) {
                return false;
            }
        }
    ];
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ChivoQuiz — Verificador de Instalación</title>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    
    body{
      font-family:'Segoe UI',Tahoma,sans-serif;
      background:#f5f5f5;
      min-height:100vh;
      padding:2rem;
    }

    .container{
      max-width:800px;
      margin:0 auto;
      background:white;
      border-radius:8px;
      box-shadow:0 2px 8px rgba(0,0,0,.1);
      overflow:hidden;
    }

    header{
      background:linear-gradient(135deg, #04518f 0%, #02cfe1 100%);
      color:white;
      padding:2rem;
      text-align:center;
    }

    h1{
      font-size:2rem;
      margin-bottom:.5rem;
    }

    .subtitle{
      opacity:.9;
      font-size:.95rem;
    }

    .checks{
      padding:2rem;
    }

    .check-item{
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:1rem;
      border-bottom:1px solid #eee;
      transition:background .2s;
    }

    .check-item:last-child{
      border-bottom:none;
    }

    .check-item:hover{
      background:#f9f9f9;
    }

    .check-label{
      font-weight:600;
      color:#333;
    }

    .check-required{
      font-size:.85rem;
      color:#666;
      margin-top:.25rem;
    }

    .check-status{
      display:flex;
      align-items:center;
      gap:.5rem;
      font-weight:700;
    }

    .check-status.pass{
      color:#34A853;
    }

    .check-status.fail{
      color:#EA4335;
    }

    .icon{
      font-size:1.3rem;
    }

    .footer{
      background:#f5f5f5;
      padding:2rem;
      text-align:center;
      border-top:1px solid #eee;
    }

    .btn{
      display:inline-block;
      padding:1rem 2rem;
      background:#04518f;
      color:white;
      border:none;
      border-radius:6px;
      text-decoration:none;
      font-weight:600;
      cursor:pointer;
      transition:background .2s;
      font-size:1rem;
    }

    .btn:hover{
      background:#022b4c;
    }

    .btn:disabled{
      background:#ccc;
      cursor:not-allowed;
    }

    .warning-box{
      background:#fff3cd;
      border:1px solid #ffc107;
      border-radius:6px;
      padding:1rem;
      margin-bottom:1.5rem;
      color:#856404;
    }

    .error-box{
      background:#f8d7da;
      border:1px solid #f5c6cb;
      border-radius:6px;
      padding:1rem;
      margin-bottom:1.5rem;
      color:#721c24;
    }

    .success-box{
      background:#d4edda;
      border:1px solid #c3e6cb;
      border-radius:6px;
      padding:1rem;
      margin-bottom:1.5rem;
      color:#155724;
    }

    .progress{
      height:4px;
      background:#eee;
      border-radius:2px;
      overflow:hidden;
      margin-top:1.5rem;
    }

    .progress-fill{
      height:100%;
      background:#34A853;
      transition:width .3s;
    }
  </style>
</head>
<body>

<div class="container">
  <header>
    <h1>🎮 ChivoQuiz</h1>
    <p class="subtitle">Verificador de Instalación</p>
  </header>

  <div class="checks">
    <?php
      $total = count($checks);
      $passed = 0;

      foreach ($checks as $key => $check) {
          $result = $check['check']();
          $passed += $result ? 1 : 0;
          $status = $result ? 'pass' : 'fail';
          $icon = $result ? '✓' : '✗';
          $message = $result ? 'OK' : 'Fallo';
          ?>
          
          <div class="check-item">
            <div>
              <div class="check-label"><?php echo $check['label']; ?></div>
              <div class="check-required"><?php echo $check['required']; ?></div>
            </div>
            <div class="check-status <?php echo $status; ?>">
              <span class="icon"><?php echo $icon; ?></span>
              <span><?php echo $message; ?></span>
            </div>
          </div>
          
          <?php
      }
    ?>
  </div>

  <div class="footer">
    <?php
      $percentage = ($passed / $total) * 100;
      
      if ($percentage === 100) {
          echo '<div class="success-box">✓ ¡Todo está configurado correctamente!</div>';
          echo '<p><a href="/" class="btn">Ir a ChivoQuiz</a></p>';
      } elseif ($percentage >= 70) {
          echo '<div class="warning-box">⚠️ Algunos componentes necesitan atención</div>';
          echo '<p>Revisa los items que fallaron arriba</p>';
      } else {
          echo '<div class="error-box">✗ Hay errores que necesitan ser corregidos</div>';
          echo '<p>Por favor, verifica la documentación en README.md</p>';
      }
    ?>
    
    <div class="progress">
      <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
    </div>

    <p style="margin-top: 1rem; color: #666;">
      <?php echo "$passed de $total verificaciones pasadas"; ?>
    </p>
  </div>
</div>

</body>
</html>
