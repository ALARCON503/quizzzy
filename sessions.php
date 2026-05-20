<?php
/**
 * ============================================================
 *  API — Host: Gestionar Sesiones de Juego en Vivo
 *  api/host/sessions.php
 * ============================================================
 */

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../../config.php';

if (!isset($_SESSION['user_id'])) {
    json_error('No autenticado', 401);
}

$user_id = (int) $_SESSION['user_id'];
$method = http_method();

try {
    $db = db_pdo();

    // POST - Iniciar nueva sesión de juego
    if ($method === 'POST') {
        $data = request_body();
        $quiz_id = (int) ($data['quiz_id'] ?? 0);
        
        if (!$quiz_id) {
            json_error('Quiz ID requerido', 400);
        }
        
        // Verificar que quiz existe y es del usuario
        $stmt = $db->prepare('SELECT id FROM quizzes WHERE id = ? AND owner_id = ?');
        $stmt->execute([$quiz_id, $user_id]);
        if (!$stmt->fetch()) {
            json_error('Quiz no encontrado', 404);
        }
        
        // Generar código único de 6 caracteres
        do {
            $game_code = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $stmt = $db->prepare('SELECT id FROM game_sessions WHERE game_code = ? AND status IN ("lobby", "active")');
            $stmt->execute([$game_code]);
        } while ($stmt->fetch());
        
        // Crear sesión
        $stmt = $db->prepare('
            INSERT INTO game_sessions 
            (quiz_id, host_id, game_code, status, game_mode, allow_guests, show_leaderboard, show_answers, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');
        
        $stmt->execute([
            $quiz_id,
            $user_id,
            $game_code,
            'lobby',
            'classic',
            1,
            1,
            1
        ]);
        
        $session_id = $db->lastInsertId();
        
        // Cargar preguntas del quiz en la sesión
        $stmt = $db->prepare('SELECT id, sort_order, time_limit, points FROM questions WHERE quiz_id = ? AND is_active = 1 ORDER BY sort_order ASC');
        $stmt->execute([$quiz_id]);
        $questions = $stmt->fetchAll();
        
        foreach ($questions as $idx => $question) {
            $stmt = $db->prepare('
                INSERT INTO game_questions (game_session_id, question_id, sort_order, time_limit, points, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $session_id,
                $question['id'],
                $idx,
                $question['time_limit'],
                $question['points'],
                'pending'
            ]);
        }
        
        json_ok([
            'id' => $session_id,
            'code' => $game_code,
            'status' => 'lobby'
        ], 'Sesión iniciada', 201);
    }

    // GET - Obtener detalles de sesión
    if ($method === 'GET') {
        $session_id = (int) request_input('id', 0);
        
        if (!$session_id) {
            json_error('Session ID requerido', 400);
        }
        
        // Verificar que es el host
        $stmt = $db->prepare('
            SELECT gs.*, q.title as quiz_title, COUNT(DISTINCT gp.id) as participant_count
            FROM game_sessions gs
            JOIN quizzes q ON gs.quiz_id = q.id
            LEFT JOIN game_participants gp ON gs.id = gp.game_session_id
            WHERE gs.id = ? AND gs.host_id = ?
            GROUP BY gs.id
        ');
        $stmt->execute([$session_id, $user_id]);
        $session = $stmt->fetch();
        
        if (!$session) {
            json_error('Sesión no encontrada', 404);
        }
        
        json_ok($session, 'Sesión obtenida', 200);
    }

    // PUT - Actualizar estado de sesión (active, paused, finished)
    if ($method === 'PUT') {
        $data = request_body();
        $session_id = (int) request_input('id', 0);
        $status = trim($data['status'] ?? '');
        
        if (!$session_id || !$status) {
            json_error('Parámetros requeridos', 400);
        }
        
        // Verificar que es el host
        $stmt = $db->prepare('SELECT id FROM game_sessions WHERE id = ? AND host_id = ?');
        $stmt->execute([$session_id, $user_id]);
        if (!$stmt->fetch()) {
            json_error('No tienes permisos', 403);
        }
        
        $stmt = $db->prepare('UPDATE game_sessions SET status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$status, $session_id]);
        
        json_ok(null, 'Estado actualizado', 200);
    }

} catch (PDOException $e) {
    quizzi_db_error('Error en API de sesiones', $e->getMessage());
}
