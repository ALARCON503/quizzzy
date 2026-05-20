<?php
/**
 * ============================================================
 *  API — Player: Responder Pregunta
 *  api/player/answer-question.php
 *  
 *  POST: { session_id, participant_id, game_question_id, answer_option_id, response_time_ms }
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../../config.php';

if (http_method() !== 'POST') {
    json_error('Método no permitido', 405);
}

$data = request_body();
$session_id = (int) ($data['session_id'] ?? 0);
$participant_id = (int) ($data['participant_id'] ?? 0);
$game_question_id = (int) ($data['game_question_id'] ?? 0);
$answer_option_id = (int) ($data['answer_option_id'] ?? 0);
$response_time_ms = (int) ($data['response_time_ms'] ?? 0);

if (!$session_id || !$participant_id || !$game_question_id || !$answer_option_id) {
    json_error('Parámetros incompletos', 400);
}

try {
    $db = db_pdo();
    
    // Verificar que participante existe
    $stmt = $db->prepare('
        SELECT gp.id, gp.score, q.time_limit, q.points
        FROM game_participants gp
        JOIN game_sessions gs ON gp.game_session_id = gs.id
        JOIN game_questions q ON gs.id = q.game_session_id AND gp.game_session_id = q.game_session_id
        WHERE gp.id = ? AND gp.game_session_id = ? AND q.id = ?
    ');
    $stmt->execute([$participant_id, $session_id, $game_question_id]);
    $data_check = $stmt->fetch();
    
    if (!$data_check) {
        json_error('Participante o pregunta no válido', 403);
    }
    
    // Verificar que no ha respondido ya
    $stmt = $db->prepare('
        SELECT id FROM player_responses 
        WHERE game_question_id = ? AND participant_id = ?
    ');
    $stmt->execute([$game_question_id, $participant_id]);
    if ($stmt->fetch()) {
        json_error('Ya has respondido esta pregunta', 400);
    }
    
    // Verificar si la respuesta es correcta
    $stmt = $db->prepare('SELECT is_correct FROM answer_options WHERE id = ?');
    $stmt->execute([$answer_option_id]);
    $answer = $stmt->fetch();
    
    if (!$answer) {
        json_error('Opción no válida', 400);
    }
    
    $is_correct = (int) $answer['is_correct'];
    
    // Calcular puntos
    $points = 0;
    if ($is_correct) {
        $base_points = $data_check['points'];
        // Bonus por rapidez: más puntos si respondió rápido
        $bonus_multiplier = max(0.3, 1 - ($response_time_ms / ($data_check['time_limit'] * 1000)));
        $points = (int) ($base_points * $bonus_multiplier);
    }
    
    // Insertar respuesta
    $stmt = $db->prepare('
        INSERT INTO player_responses 
        (game_question_id, participant_id, answer_option_id, is_correct, points_earned, response_time_ms, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ');
    
    $stmt->execute([
        $game_question_id,
        $participant_id,
        $answer_option_id,
        $is_correct,
        $points,
        $response_time_ms
    ]);
    
    // Actualizar estadísticas del participante
    $correct_increment = $is_correct ? 1 : 0;
    $wrong_increment = $is_correct ? 0 : 1;
    
    $stmt = $db->prepare('
        UPDATE game_participants 
        SET 
            score = score + ?,
            correct_count = correct_count + ?,
            wrong_count = wrong_count + ?
        WHERE id = ?
    ');
    
    $stmt->execute([
        $points,
        $correct_increment,
        $wrong_increment,
        $participant_id
    ]);
    
    json_ok([
        'is_correct' => (bool) $is_correct,
        'points_earned' => $points,
        'total_score' => $data_check['score'] + $points
    ], 'Respuesta registrada', 200);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al registrar respuesta', $e->getMessage());
}
