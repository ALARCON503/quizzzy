<?php
/**
 * ============================================================
 *  API — Player: Unirse a Sesión con Código
 *  api/player/join-session.php
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../../config.php';

$data = request_body();
$game_code = strtoupper(trim($data['code'] ?? ''));
$nickname = trim($data['nickname'] ?? '');

if (!$game_code || strlen($game_code) < 4) {
    json_error('Código inválido', 400);
}

if (!$nickname || strlen($nickname) < 2) {
    json_error('Nickname requerido', 400);
}

try {
    $db = db_pdo();
    
    // Buscar sesión activa
    $stmt = $db->prepare('
        SELECT id, quiz_id, allow_guests, max_players
        FROM game_sessions 
        WHERE game_code = ? AND status IN ("lobby", "active")
    ');
    $stmt->execute([$game_code]);
    $session = $stmt->fetch();
    
    if (!$session) {
        json_error('Sesión no encontrada', 404);
    }
    
    // Verificar max players
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM game_participants WHERE game_session_id = ?');
    $stmt->execute([$session['id']]);
    $result = $stmt->fetch();
    
    if ($result['count'] >= $session['max_players']) {
        json_error('Sesión llena', 400);
    }
    
    // Generar color aleatorio para avatar
    $colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E2'];
    $avatar_color = $colors[array_rand($colors)];
    
    $user_id = $_SESSION['user_id'] ?? null;
    
    // Crear participante
    $stmt = $db->prepare('
        INSERT INTO game_participants 
        (game_session_id, user_id, nickname, avatar_color, is_active, joined_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ');
    
    $stmt->execute([
        $session['id'],
        $user_id,
        $nickname,
        $avatar_color,
        1
    ]);
    
    $participant_id = $db->lastInsertId();
    
    // Obtener detalles de sesión
    $stmt = $db->prepare('
        SELECT gs.*, q.title as quiz_title, COUNT(DISTINCT qu.id) as question_count
        FROM game_sessions gs
        JOIN quizzes q ON gs.quiz_id = q.id
        LEFT JOIN questions qu ON q.id = qu.quiz_id
        WHERE gs.id = ?
        GROUP BY gs.id
    ');
    $stmt->execute([$session['id']]);
    $session_details = $stmt->fetch();
    
    json_ok([
        'session_id' => $session['id'],
        'participant_id' => $participant_id,
        'nickname' => $nickname,
        'avatar_color' => $avatar_color,
        'quiz_title' => $session_details['quiz_title'],
        'status' => $session_details['status']
    ], 'Sesión unida', 201);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al unirse a sesión', $e->getMessage());
}
