-- ============================================================
-- Tablas adicionales para Google OAuth y sesiones
-- ============================================================

-- Tabla de Usuarios (si no existe)
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `google_id` varchar(255) UNIQUE DEFAULT NULL COMMENT 'ID de Google',
  `email` varchar(180) UNIQUE NOT NULL,
  `name` varchar(120) NOT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `xp` int(10) UNSIGNED DEFAULT 0 COMMENT 'Puntos de experiencia',
  `level` int(10) UNSIGNED DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  KEY `idx_email` (`email`),
  KEY `idx_google_id` (`google_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Sesiones PHP
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` varchar(255) PRIMARY KEY,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `data` longtext,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(300) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  KEY `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Quizzes (preguntas y respuestas)
CREATE TABLE IF NOT EXISTS `questions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` bigint(20) UNSIGNED NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple', 'single', 'true_false', 'ordering', 'open') DEFAULT 'single',
  `media_url` varchar(500) DEFAULT NULL,
  `difficulty` enum('easy', 'medium', 'hard') DEFAULT 'medium',
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Quizzes de usuario
CREATE TABLE IF NOT EXISTS `user_quizzes` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `question_count` smallint(5) UNSIGNED DEFAULT 0,
  `plays_count` int(10) UNSIGNED DEFAULT 0,
  `rating` decimal(3,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  KEY `idx_user_id` (`user_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Agregar columnas faltantes a game_sessions si es necesario
ALTER TABLE `game_sessions` 
ADD CONSTRAINT FK_game_sessions_users 
FOREIGN KEY (`host_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

-- Agregar relación entre game_participants y users
ALTER TABLE `game_participants` 
ADD CONSTRAINT FK_game_participants_users 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

