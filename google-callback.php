<?php
/**
 * ============================================================
 *  Google OAuth Callback
 *  auth/google-callback.php
 *
 *  Recibe el código de autorización de Google y crea sesión
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config.php';

// Obtener datos del callback
$code = request_input('code');
$state = request_input('state');
$error = request_input('error');

// Verificar estado de CSRF
if (!$code || $state !== ($_SESSION['oauth_state'] ?? null)) {
    if ($error) {
        http_response_code(401);
        die('Error de autenticación: ' . htmlspecialchars($error));
    }
    http_response_code(400);
    die('Estado CSRF inválido. Intenta nuevamente.');
}

// Configuración de Google OAuth
$google_client_id = getenv('GOOGLE_CLIENT_ID') ?: $_ENV['GOOGLE_CLIENT_ID'] ?? 'TU_CLIENT_ID';
$google_client_secret = getenv('GOOGLE_CLIENT_SECRET') ?: $_ENV['GOOGLE_CLIENT_SECRET'] ?? 'TU_CLIENT_SECRET';
$redirect_uri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') .
                $_SERVER['HTTP_HOST'] . '/auth/google-callback.php';

// Intercambiar código por token
$token_url = 'https://oauth2.googleapis.com/token';
$token_data = [
    'code' => $code,
    'client_id' => $google_client_id,
    'client_secret' => $google_client_secret,
    'redirect_uri' => $redirect_uri,
    'grant_type' => 'authorization_code',
];

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    http_response_code(401);
    die('Error al obtener token de Google');
}

$token_response = json_decode($response, true);
$access_token = $token_response['access_token'] ?? null;

if (!$access_token) {
    http_response_code(401);
    die('Token de acceso no obtenido');
}

// Obtener información del usuario de Google
$userinfo_url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . urlencode($access_token);
$ch = curl_init($userinfo_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
$userinfo_response = curl_exec($ch);
curl_close($ch);

$user_data = json_decode($userinfo_response, true);

if (!$user_data || !isset($user_data['email'])) {
    http_response_code(401);
    die('No se pudieron obtener datos del usuario');
}

// Conectar o crear usuario en BD
try {
    $db = db_pdo();
    
    // Buscar usuario existente
    $stmt = $db->prepare('SELECT id, name, email, avatar_url FROM users WHERE google_id = ? LIMIT 1');
    $stmt->execute([$user_data['id']]);
    $existing_user = $stmt->fetch();
    
    if ($existing_user) {
        $user_id = $existing_user['id'];
    } else {
        // Crear nuevo usuario
        $stmt = $db->prepare(
            'INSERT INTO users (google_id, email, name, avatar_url, created_at) 
             VALUES (?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $user_data['id'],
            $user_data['email'],
            $user_data['name'] ?? substr($user_data['email'], 0, strpos($user_data['email'], '@')),
            $user_data['picture'] ?? null,
        ]);
        $user_id = $db->lastInsertId();
    }
    
    // Crear sesión
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_email'] = $user_data['email'];
    $_SESSION['user_name'] = $user_data['name'] ?? '';
    $_SESSION['user_avatar'] = $user_data['picture'] ?? null;
    $_SESSION['access_token'] = $access_token;
    $_SESSION['authenticated_at'] = time();
    
    // Limpiar estado CSRF
    unset($_SESSION['oauth_state']);
    
    // Redirigir al dashboard/inicio del juego
    header('Location: /game.php');
    exit;
    
} catch (PDOException $e) {
    quizzi_db_error('Error al crear/buscar usuario', $e->getMessage());
}
