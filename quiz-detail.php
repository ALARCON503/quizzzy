<?php
/**
 * ============================================================
 *  API — Obtener Quiz con Preguntas
 *  api/quiz-detail.php?id=123
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    json_error('No autenticado', 401);
}

$quiz_id = (int) request_input('id', 0);

if (!$quiz_id) {
    json_error('ID de quiz requerido', 400);
}

try {
    $db = db_pdo();
    
    // Obtener el quiz
    $stmt = $db->prepare('
        SELECT * FROM user_quizzes WHERE id = ? AND (is_public = 1 OR user_id = ?)
    ');
    $stmt->execute([$quiz_id, $_SESSION['user_id']]);
    $quiz = $stmt->fetch();
    
    if (!$quiz) {
        json_error('Quiz no encontrado', 404);
    }
    
    // Obtener las preguntas del quiz (desde la tabla questions relacionada)
    // Nota: Asumimos que existe una tabla que relacione quizzes con preguntas
    $stmt = $db->prepare('
        SELECT 
            q.id,
            q.question_text,
            q.question_type,
            q.media_url,
            q.difficulty
        FROM questions q
        WHERE q.quiz_id = ?
        ORDER BY q.sort_order ASC
    ');
    $stmt->execute([$quiz_id]);
    $questions = $stmt->fetchAll();
    
    // Obtener las opciones de respuesta para cada pregunta
    foreach ($questions as &$question) {
        $stmt = $db->prepare('
            SELECT id, answer_text, media_url, is_correct, color_hex
            FROM answer_options
            WHERE question_id = ?
            ORDER BY sort_order ASC
        ');
        $stmt->execute([$question['id']]);
        $question['options'] = $stmt->fetchAll();
    }
    
    $result = [
        'quiz' => $quiz,
        'questions' => $questions
    ];
    
    json_ok($result, 'Quiz obtenido correctamente', 200);
    
} catch (PDOException $e) {
    quizzi_db_error('Error al obtener quiz', $e->getMessage());
}
