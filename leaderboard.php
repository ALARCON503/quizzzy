<?php
/**
 * ============================================================
 *  API — Player/Host: Ver Leaderboard
 *  api/leaderboard.php?session_id=123
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../../config.php';

$session_id = (int) request_input('session_id', 0);

if (!$session_id) {
    json_error('Session ID requerido', 400);
}

try {
    $db = db_pdo();
    
    // Verificar que sesión existe
    $stmt = $db->prepare('SELECT id FROM game_sessions WHERE id = ?');
    $stmt->execute([$session_id]);
    if (!$stmt->fetch()) {
        json_error('Sesión no encontrada', 404);
    }
    
    // Obtener leaderboard
    $stmt = $db->prepare('
        SELECT 
            gp.id,
            gp.nickname,
            COALESCE(u.avatar_url, NULL) as avatar_url,
            gp.avatar_color,
            gp.score,
            gp.correct_count,
            gp.wrong_count,
            gp.max_streak,
            ROW_NUMBER() OVER (ORDER BY gp.score DESC, gp.correct_count DESC) as rank
        FROM game_participants gp
        LEFT JOIN users u ON gp.user_id = u.id
        WHERE gp.game_session_id = ? AND gp.is_active = 1
        ORDER BY gp.score DESC, gp.correct_count DESC
        LIMIT 100
    ');
    $stmt->execute([$session_id]);
    $leaderboard = $stmt->fetchAll();
    
    // Obtener top 3 para podium
    $podium = array_slice($leaderboard, 0, 3);
    
    json_ok([
        'podium' => $podium,
        'leaderboard' => $leaderboard
    ], 'Leaderboard obtenido', 200);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al obtener leaderboard', $e->getMessage());
}
