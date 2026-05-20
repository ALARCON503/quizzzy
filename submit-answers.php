<?php
/**
 * ============================================================
 *  API — Enviar Respuestas de Quiz
 *  api/submit-answers.php
 *  
 *  POST: { game_session_id, question_id, answer_option_id, response_time_ms }
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config.php';

// Solo POST
if (http_method() !== 'POST') {
    json_error('Método no permitido', 405);
}

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    json_error('No autenticado', 401);
}

$data = request_body();
$game_session_id = (int) ($data['game_session_id'] ?? 0);
$question_id = (int) ($data['question_id'] ?? 0);
$answer_option_id = (int) ($data['answer_option_id'] ?? 0);
$response_time_ms = (int) ($data['response_time_ms'] ?? 0);

if (!$game_session_id || !$question_id || !$answer_option_id) {
    json_error('Datos incompletos', 400);
}

try {
    $db = db_pdo();
    
    // Verificar que el usuario es participante de esta sesión
    $stmt = $db->prepare('
        SELECT id FROM game_participants 
        WHERE game_session_id = ? AND user_id = ?
    ');
    $stmt->execute([$game_session_id, $_SESSION['user_id']]);
    $participant = $stmt->fetch();
    
    if (!$participant) {
        json_error('No eres participante de esta sesión', 403);
    }
    
    $participant_id = $participant['id'];
    
    // Obtener la pregunta y verificar que existe
    $stmt = $db->prepare('SELECT id FROM game_questions WHERE id = ? AND game_session_id = ?');
    $stmt->execute([$question_id, $game_session_id]);
    $game_question = $stmt->fetch();
    
    if (!$game_question) {
        json_error('Pregunta no encontrada en esta sesión', 404);
    }
    
    // Verificar si la respuesta es correcta
    $stmt = $db->prepare('SELECT is_correct FROM answer_options WHERE id = ?');
    $stmt->execute([$answer_option_id]);
    $answer = $stmt->fetch();
    
    $is_correct = $answer['is_correct'] ?? false;
    
    // Insertar la respuesta
    $stmt = $db->prepare('
        INSERT INTO player_responses 
        (game_question_id, participant_id, answer_option_id, is_correct, response_time_ms, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ');
    
    $stmt->execute([
        $game_question['id'],
        $participant_id,
        $answer_option_id,
        $is_correct ? 1 : 0,
        $response_time_ms
    ]);
    
    // Calcular puntos (básico: 100 si correcto, 0 si incorrecto)
    $points = $is_correct ? 100 : 0;
    
    json_ok([
        'is_correct' => (bool) $is_correct,
        'points_earned' => $points
    ], 'Respuesta registrada', 200);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al guardar respuesta', $e->getMessage());
}
