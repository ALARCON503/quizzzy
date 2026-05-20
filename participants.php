<?php
/**
 * ============================================================
 *  API — Host: Ver Participantes y Leaderboard
 *  api/host/participants.php
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../../config.php';

if (!isset($_SESSION['user_id'])) {
    json_error('No autenticado', 401);
}

$user_id = (int) $_SESSION['user_id'];
$session_id = (int) request_input('session_id', 0);

if (!$session_id) {
    json_error('Session ID requerido', 400);
}

try {
    $db = db_pdo();
    
    // Verificar que es el host
    $stmt = $db->prepare('SELECT id FROM game_sessions WHERE id = ? AND host_id = ?');
    $stmt->execute([$session_id, $user_id]);
    if (!$stmt->fetch()) {
        json_error('No tienes permisos', 403);
    }
    
    // Obtener participantes
    $stmt = $db->prepare('
        SELECT 
            gp.id,
            gp.user_id,
            u.name as user_name,
            u.avatar_url,
            gp.nickname,
            gp.avatar_color,
            gp.score,
            gp.correct_count,
            gp.wrong_count,
            gp.streak,
            gp.is_active,
            gp.joined_at
        FROM game_participants gp
        LEFT JOIN users u ON gp.user_id = u.id
        WHERE gp.game_session_id = ?
        ORDER BY gp.score DESC, gp.correct_count DESC
    ');
    $stmt->execute([$session_id]);
    $participants = $stmt->fetchAll();
    
    // Calcular ranking
    foreach ($participants as &$p) {
        $p['rank'] = ($p['score'] > 0) ? array_search($p['id'], array_column($participants, 'id')) + 1 : count($participants);
    }
    
    json_ok($participants, 'Participantes obtenidos', 200);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al obtener participantes', $e->getMessage());
}
