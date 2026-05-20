<?php
/**
 * ============================================================
 *  API — Player: Obtener Pregunta Actual
 *  api/player/current-question.php?session_id=123&participant_id=456
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../../config.php';

$session_id = (int) request_input('session_id', 0);
$participant_id = (int) request_input('participant_id', 0);

if (!$session_id || !$participant_id) {
    json_error('Parámetros requeridos', 400);
}

try {
    $db = db_pdo();
    
    // Verificar que participante existe y es parte de la sesión
    $stmt = $db->prepare('
        SELECT id FROM game_participants 
        WHERE id = ? AND game_session_id = ?
    ');
    $stmt->execute([$participant_id, $session_id]);
    if (!$stmt->fetch()) {
        json_error('Participante no válido', 403);
    }
    
    // Obtener sesión
    $stmt = $db->prepare('
        SELECT current_question_index, status FROM game_sessions WHERE id = ?
    ');
    $stmt->execute([$session_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        json_error('Sesión no encontrada', 404);
    }
    
    // Si el juego no está activo, no mostrar pregunta
    if ($session['status'] !== 'active') {
        json_ok([
            'status' => $session['status'],
            'question' => null,
            'message' => 'Esperando que anfitrión inicie...'
        ], 'Sesión no activa', 200);
    }
    
    // Obtener pregunta actual
    $stmt = $db->prepare('
        SELECT 
            gq.id as game_question_id,
            gq.question_id,
            gq.time_limit,
            gq.points,
            q.question_text,
            q.media_url,
            q.media_type,
            TIMESTAMPDIFF(SECOND, gq.started_at, NOW()) as seconds_elapsed
        FROM game_questions gq
        JOIN questions q ON gq.question_id = q.id
        WHERE gq.game_session_id = ? AND gq.sort_order = ?
    ');
    $stmt->execute([$session_id, $session['current_question_index']]);
    $question = $stmt->fetch();
    
    if (!$question) {
        json_ok([
            'status' => 'finished',
            'question' => null,
            'message' => 'Juego terminado'
        ], 'Juego completado', 200);
    }
    
    // Obtener opciones de respuesta
    $stmt = $db->prepare('
        SELECT id, answer_text, sort_order, color_hex
        FROM answer_options 
        WHERE question_id = ?
        ORDER BY sort_order ASC
    ');
    $stmt->execute([$question['question_id']]);
    $question['options'] = $stmt->fetchAll();
    
    // Verificar si ya respondió
    $stmt = $db->prepare('
        SELECT is_correct FROM player_responses 
        WHERE game_question_id = ? AND participant_id = ?
    ');
    $stmt->execute([$question['game_question_id'], $participant_id]);
    $response = $stmt->fetch();
    
    $question['already_responded'] = $response ? true : false;
    
    // Calcular tiempo restante
    $time_remaining = max(0, $question['time_limit'] - (int)$question['seconds_elapsed']);
    $question['time_remaining'] = $time_remaining;
    
    unset($question['seconds_elapsed']);
    
    json_ok([
        'status' => 'active',
        'question' => $question,
        'question_number' => $session['current_question_index'] + 1
    ], 'Pregunta obtenida', 200);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al obtener pregunta', $e->getMessage());
}
