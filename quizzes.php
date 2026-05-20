<?php
/**
 * ============================================================
 *  API — Host: Crear/Listar/Editar Quizzes
 *  api/host/quizzes.php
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

    // GET - Listar mis quizzes
    if ($method === 'GET') {
        $stmt = $db->prepare('
            SELECT 
                q.id,
                q.title,
                q.description,
                q.cover_image_url,
                q.is_public,
                q.is_published,
                COUNT(DISTINCT qu.id) as question_count,
                q.play_count,
                q.rating_avg,
                q.created_at,
                q.updated_at
            FROM quizzes q
            LEFT JOIN questions qu ON q.id = qu.quiz_id
            WHERE q.owner_id = ? AND q.deleted_at IS NULL
            GROUP BY q.id
            ORDER BY q.created_at DESC
            LIMIT 100
        ');
        $stmt->execute([$user_id]);
        $quizzes = $stmt->fetchAll();
        
        json_ok($quizzes, 'Quizzes obtenidos', 200);
    }

    // POST - Crear nuevo quiz
    if ($method === 'POST') {
        $data = request_body();
        
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $is_public = (int) ($data['is_public'] ?? 0);
        
        if (!$title || strlen($title) < 3) {
            json_error('Título debe tener mínimo 3 caracteres', 400);
        }
        
        // Generar slug
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
        $slug = trim($slug, '-') . '-' . substr(md5(time()), 0, 6);
        
        $stmt = $db->prepare('
            INSERT INTO quizzes 
            (owner_id, title, slug, description, is_public, language, time_per_question, points_per_question, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');
        
        $stmt->execute([
            $user_id,
            $title,
            $slug,
            $description,
            $is_public,
            'es',
            30,
            100
        ]);
        
        $quiz_id = $db->lastInsertId();
        
        json_ok(['id' => $quiz_id], 'Quiz creado', 201);
    }

    // PUT - Actualizar quiz
    if ($method === 'PUT') {
        $data = request_body();
        $quiz_id = (int) request_input('id', 0);
        
        if (!$quiz_id) {
            json_error('ID de quiz requerido', 400);
        }
        
        // Verificar que es propietario
        $stmt = $db->prepare('SELECT id FROM quizzes WHERE id = ? AND owner_id = ?');
        $stmt->execute([$quiz_id, $user_id]);
        if (!$stmt->fetch()) {
            json_error('No tienes permisos', 403);
        }
        
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $is_public = (int) ($data['is_public'] ?? 0);
        $is_published = (int) ($data['is_published'] ?? 0);
        
        $stmt = $db->prepare('
            UPDATE quizzes 
            SET title = ?, description = ?, is_public = ?, is_published = ?, updated_at = NOW()
            WHERE id = ? AND owner_id = ?
        ');
        
        $stmt->execute([$title, $description, $is_public, $is_published, $quiz_id, $user_id]);
        
        json_ok(null, 'Quiz actualizado', 200);
    }

    // DELETE - Eliminar quiz
    if ($method === 'DELETE') {
        $quiz_id = (int) request_input('id', 0);
        
        // Soft delete
        $stmt = $db->prepare('
            UPDATE quizzes 
            SET deleted_at = NOW()
            WHERE id = ? AND owner_id = ?
        ');
        
        $stmt->execute([$quiz_id, $user_id]);
        
        json_ok(null, 'Quiz eliminado', 200);
    }

} catch (PDOException $e) {
    quizzi_db_error('Error en API de quizzes', $e->getMessage());
}
