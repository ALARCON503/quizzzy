<?php
/**
 * ============================================================
 *  API — Host: Gestionar Preguntas en Vivo
 *  api/host/questions.php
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
$action = trim(request_input('action', 'current'));

if (!$session_id) {
    json_error('Session ID requerido', 400);
}

try {
    $db = db_pdo();
    
    // Verificar que es el host
    $stmt = $db->prepare('SELECT id, current_question_index FROM game_sessions WHERE id = ? AND host_id = ?');
    $stmt->execute([$session_id, $user_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        json_error('No tienes permisos', 403);
    }

    // Obtener pregunta actual
    if ($action === 'current') {
        $stmt = $db->prepare('
            SELECT 
                gq.id,
                gq.question_id,
                gq.sort_order,
                gq.time_limit,
                gq.points,
                gq.status,
                gq.started_at,
                q.question_text,
                q.media_url,
                q.media_type,
                qt.code as question_type,
                COUNT(DISTINCT gp.id) as total_responses,
                SUM(CASE WHEN pr.is_correct = 1 THEN 1 ELSE 0 END) as correct_responses
            FROM game_questions gq
            JOIN questions q ON gq.question_id = q.id
            LEFT JOIN question_types qt ON q.type_id = qt.id
            LEFT JOIN player_responses pr ON gq.id = pr.game_question_id
            LEFT JOIN game_participants gp ON gq.game_session_id = gp.game_session_id
            WHERE gq.game_session_id = ? AND gq.sort_order = ?
            GROUP BY gq.id
        ');
        $stmt->execute([$session_id, $session['current_question_index']]);
        $current_q = $stmt->fetch();
        
        if (!$current_q) {
            json_error('No hay pregunta actual', 404);
        }
        
        // Obtener opciones de respuesta
        $stmt = $db->prepare('
            SELECT 
                ao.id,
                ao.answer_text,
                ao.color_hex,
                ao.is_correct,
                COUNT(pr.id) as response_count
            FROM answer_options ao
            LEFT JOIN player_responses pr ON ao.id = pr.answer_option_id AND pr.game_question_id = ?
            WHERE ao.question_id = ?
            GROUP BY ao.id
            ORDER BY ao.sort_order
        ');
        $stmt->execute([$current_q['id'], $current_q['question_id']]);
        $current_q['options'] = $stmt->fetchAll();
        
        json_ok($current_q, 'Pregunta actual obtenida', 200);
    }

    // Avanzar a siguiente pregunta
    if ($action === 'next') {
        $next_index = $session['current_question_index'] + 1;
        
        // Verificar que existe siguiente pregunta
        $stmt = $db->prepare('SELECT id FROM game_questions WHERE game_session_id = ? AND sort_order = ?');
        $stmt->execute([$session_id, $next_index]);
        if (!$stmt->fetch()) {
            json_error('No hay más preguntas', 400);
        }
        
        // Marcar anterior como done
        $stmt = $db->prepare('
            UPDATE game_questions 
            SET status = ?, ended_at = NOW()
            WHERE game_session_id = ? AND sort_order = ?
        ');
        $stmt->execute(['done', $session_id, $session['current_question_index']]);
        
        // Activar siguiente
        $stmt = $db->prepare('
            UPDATE game_questions 
            SET status = ?, started_at = NOW()
            WHERE game_session_id = ? AND sort_order = ?
        ');
        $stmt->execute(['active', $session_id, $next_index]);
        
        // Actualizar índice en sesión
        $stmt = $db->prepare('UPDATE game_sessions SET current_question_index = ? WHERE id = ?');
        $stmt->execute([$next_index, $session_id]);
        
        json_ok(['next_index' => $next_index], 'Pregunta avanzada', 200);
    }

    // Terminar juego (no hay más preguntas)
    if ($action === 'finish') {
        $stmt = $db->prepare('
            UPDATE game_sessions 
            SET status = ?, ended_at = NOW()
            WHERE id = ?
        ');
        $stmt->execute(['finished', $session_id]);
        
        json_ok(null, 'Juego terminado', 200);
    }

} catch (PDOException $e) {
    quizzi_db_error('Error al gestionar preguntas', $e->getMessage());
}
