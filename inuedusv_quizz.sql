-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 20-05-2026 a las 02:24:54
-- Versión del servidor: 10.5.29-MariaDB
-- Versión de PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `inuedusv_quizz`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `achievements`
--

CREATE TABLE `achievements` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(60) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(300) DEFAULT NULL,
  `icon_url` varchar(500) DEFAULT NULL,
  `badge_color` char(7) DEFAULT NULL,
  `xp_reward` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Logro secreto'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `activity_log`
--

CREATE TABLE `activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL COMMENT 'quiz.create | game.join | user.login, etc.',
  `model_type` varchar(60) DEFAULT NULL,
  `model_id` bigint(20) UNSIGNED DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Auditoría de acciones del sistema';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `answer_options`
--

CREATE TABLE `answer_options` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `question_id` bigint(20) UNSIGNED NOT NULL,
  `answer_text` varchar(500) NOT NULL,
  `media_url` varchar(500) DEFAULT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `correct_order` tinyint(3) UNSIGNED DEFAULT NULL COMMENT 'Para tipo ordering',
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `color_hex` char(7) DEFAULT NULL COMMENT 'Color del botón en el juego',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'Subcategorías',
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL COMMENT 'Clase icon o emoji',
  `color_hex` char(7) DEFAULT NULL COMMENT '#RRGGBB',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(6) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `friendships`
--

CREATE TABLE `friendships` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `friend_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('pending','accepted','blocked') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `game_invitations`
--

CREATE TABLE `game_invitations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_session_id` bigint(20) UNSIGNED NOT NULL,
  `invited_by` bigint(20) UNSIGNED NOT NULL,
  `invited_email` varchar(180) NOT NULL,
  `invited_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `token` varchar(80) NOT NULL,
  `expires_at` datetime NOT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `game_participants`
--

CREATE TABLE `game_participants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_session_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL si es invitado sin cuenta',
  `team_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nickname` varchar(80) NOT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `avatar_color` char(7) DEFAULT NULL COMMENT 'Color asignado al azar en lobby',
  `score` int(11) NOT NULL DEFAULT 0,
  `correct_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `wrong_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `streak` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `max_streak` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `rank` smallint(5) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0 si se desconectó',
  `is_kicked` tinyint(1) NOT NULL DEFAULT 0,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `left_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Jugadores en una sesión';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `game_questions`
--

CREATE TABLE `game_questions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_session_id` bigint(20) UNSIGNED NOT NULL,
  `question_id` bigint(20) UNSIGNED NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `time_limit` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `points` smallint(5) UNSIGNED NOT NULL DEFAULT 100,
  `started_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `status` enum('pending','active','reviewing','done') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `game_sessions`
--

CREATE TABLE `game_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quiz_id` bigint(20) UNSIGNED NOT NULL,
  `host_id` bigint(20) UNSIGNED NOT NULL COMMENT 'Usuario que crea/dirige el juego',
  `game_code` varchar(10) NOT NULL COMMENT 'Código corto para unirse (ej. ABC123)',
  `status` enum('lobby','countdown','active','paused','reviewing','finished','cancelled') NOT NULL DEFAULT 'lobby',
  `game_mode` enum('classic','team','solo','practice','exam') NOT NULL DEFAULT 'classic',
  `max_players` smallint(5) UNSIGNED NOT NULL DEFAULT 100,
  `allow_guests` tinyint(1) NOT NULL DEFAULT 1,
  `require_name` tinyint(1) NOT NULL DEFAULT 1,
  `show_leaderboard` tinyint(1) NOT NULL DEFAULT 1,
  `show_answers` tinyint(1) NOT NULL DEFAULT 1,
  `show_explanation` tinyint(1) NOT NULL DEFAULT 1,
  `randomize_questions` tinyint(1) NOT NULL DEFAULT 0,
  `randomize_answers` tinyint(1) NOT NULL DEFAULT 1,
  `lobby_music` varchar(100) DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL COMMENT 'Para juegos programados',
  `started_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `current_question_index` smallint(5) UNSIGNED DEFAULT 0,
  `settings_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Config extendida' CHECK (json_valid(`settings_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Sesión de juego en vivo';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `leaderboards`
--

CREATE TABLE `leaderboards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quiz_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = ranking global',
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `game_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `correct_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `total_time_ms` int(10) UNSIGNED DEFAULT NULL,
  `rank` smallint(5) UNSIGNED DEFAULT NULL,
  `period` enum('alltime','monthly','weekly','daily') NOT NULL DEFAULT 'alltime',
  `period_key` varchar(20) DEFAULT NULL COMMENT 'ej. 2025-06 para monthly',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `media_files`
--

CREATE TABLE `media_files` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(80) NOT NULL,
  `size_bytes` int(10) UNSIGNED NOT NULL,
  `storage_path` varchar(500) NOT NULL,
  `public_url` varchar(500) DEFAULT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'local' COMMENT 's3 | local | gcs',
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(80) NOT NULL COMMENT 'game_invite | achievement | report_resolved, etc.',
  `title` varchar(200) NOT NULL,
  `body` text DEFAULT NULL,
  `data_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Payload adicional' CHECK (json_valid(`data_json`)),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `participant_powerups`
--

CREATE TABLE `participant_powerups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `powerup_type_id` tinyint(3) UNSIGNED NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `game_question_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plans`
--

CREATE TABLE `plans` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL COMMENT 'free | basic | pro | enterprise',
  `name` varchar(80) NOT NULL,
  `price_monthly` decimal(8,2) NOT NULL DEFAULT 0.00,
  `price_yearly` decimal(8,2) NOT NULL DEFAULT 0.00,
  `max_quizzes` int(11) NOT NULL DEFAULT 5 COMMENT '-1 = ilimitado',
  `max_questions` int(11) NOT NULL DEFAULT 10 COMMENT 'por quiz',
  `max_players` int(11) NOT NULL DEFAULT 10 COMMENT 'por sesión',
  `max_game_sessions` int(11) NOT NULL DEFAULT 10 COMMENT 'por mes, -1 ilimitado',
  `allow_custom_branding` tinyint(1) NOT NULL DEFAULT 0,
  `allow_export` tinyint(1) NOT NULL DEFAULT 0,
  `allow_api_access` tinyint(1) NOT NULL DEFAULT 0,
  `allow_teams` tinyint(1) NOT NULL DEFAULT 0,
  `allow_powerups` tinyint(1) NOT NULL DEFAULT 0,
  `media_storage_mb` int(11) NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Volcado de datos para la tabla `plans`
--

INSERT INTO `plans` (`id`, `code`, `name`, `price_monthly`, `price_yearly`, `max_quizzes`, `max_questions`, `max_players`, `max_game_sessions`, `allow_custom_branding`, `allow_export`, `allow_api_access`, `allow_teams`, `allow_powerups`, `media_storage_mb`, `is_active`) VALUES
(1, 'free', 'Gratis', 0.00, 0.00, 5, 10, 10, 10, 0, 0, 0, 0, 0, 100, 1),
(2, 'basic', 'Básico', 9.99, 99.00, 20, 30, 50, 50, 0, 1, 0, 1, 1, 500, 1),
(3, 'pro', 'Pro', 19.99, 199.00, -1, -1, 200, -1, 1, 1, 1, 1, 1, 2000, 1),
(4, 'enterprise', 'Enterprise', 49.99, 499.00, -1, -1, 1000, -1, 1, 1, 1, 1, 1, 10000, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `player_responses`
--

CREATE TABLE `player_responses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_question_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `answer_option_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL para preguntas abiertas',
  `text_answer` text DEFAULT NULL COMMENT 'Para tipo open',
  `ordering_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Para tipo ordering: [id1,id2,...]' CHECK (json_valid(`ordering_json`)),
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `is_partial` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Para tipo múltiple',
  `points_earned` int(11) NOT NULL DEFAULT 0,
  `response_time_ms` int(10) UNSIGNED DEFAULT NULL COMMENT 'Milisegundos en responder',
  `bonus_points` smallint(6) NOT NULL DEFAULT 0 COMMENT 'Por rapidez, racha, etc.',
  `streak_at_answer` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Respuestas de cada jugador';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `player_response_options`
--

CREATE TABLE `player_response_options` (
  `response_id` bigint(20) UNSIGNED NOT NULL,
  `answer_option_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `powerup_types`
--

CREATE TABLE `powerup_types` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL COMMENT 'double_points | skip | fifty_fifty | freeze | shield',
  `name` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `max_per_game` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Volcado de datos para la tabla `powerup_types`
--

INSERT INTO `powerup_types` (`id`, `code`, `name`, `description`, `icon`, `max_per_game`) VALUES
(1, 'double_points', 'Doble Puntos', 'Duplica los puntos de la siguiente pregunta', NULL, 1),
(2, 'fifty_fifty', '50/50', 'Elimina dos respuestas incorrectas', NULL, 1),
(3, 'skip', 'Saltar', 'Salta la pregunta sin penalización', NULL, 1),
(4, 'freeze', 'Congelar', 'Paraliza a un oponente por 5 seg', NULL, 1),
(5, 'shield', 'Escudo', 'Protege de puntos negativos', NULL, 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `questions`
--

CREATE TABLE `questions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quiz_id` bigint(20) UNSIGNED NOT NULL,
  `type_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `question_text` text NOT NULL,
  `media_type` enum('none','image','video','audio') NOT NULL DEFAULT 'none',
  `media_url` varchar(500) DEFAULT NULL,
  `media_caption` varchar(300) DEFAULT NULL,
  `hint` text DEFAULT NULL COMMENT 'Pista opcional para el jugador',
  `explanation` text DEFAULT NULL COMMENT 'Explicación mostrada al terminar',
  `time_limit` smallint(5) UNSIGNED NOT NULL DEFAULT 30 COMMENT 'Segundos, 0 = sin límite',
  `points` smallint(5) UNSIGNED NOT NULL DEFAULT 100,
  `negative_points` smallint(5) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Puntos a restar si falla',
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `question_types`
--

CREATE TABLE `question_types` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL COMMENT 'single | multiple | true_false | order | poll | open | slide',
  `name` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Volcado de datos para la tabla `question_types`
--

INSERT INTO `question_types` (`id`, `code`, `name`, `description`) VALUES
(1, 'single', 'Opción única', 'Una sola respuesta correcta'),
(2, 'multiple', 'Opción múltiple', 'Varias respuestas correctas'),
(3, 'true_false', 'Verdadero / Falso', 'Dos opciones: verdadero o falso'),
(4, 'ordering', 'Ordenamiento', 'El jugador ordena las opciones'),
(5, 'poll', 'Encuesta', 'Sin respuesta correcta, solo vota'),
(6, 'open', 'Respuesta abierta', 'El jugador escribe su respuesta'),
(7, 'slide', 'Diapositiva', 'Slide informativo sin pregunta');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quizzes`
--

CREATE TABLE `quizzes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL COMMENT 'FK → users',
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `description` text DEFAULT NULL,
  `cover_image_url` varchar(500) DEFAULT NULL,
  `language` varchar(10) NOT NULL DEFAULT 'es',
  `difficulty` tinyint(3) UNSIGNED NOT NULL DEFAULT 2 COMMENT '1=Fácil 2=Normal 3=Difícil 4=Experto',
  `time_per_question` smallint(5) UNSIGNED NOT NULL DEFAULT 30 COMMENT 'Segundos por defecto',
  `points_per_question` smallint(5) UNSIGNED NOT NULL DEFAULT 100,
  `randomize_questions` tinyint(1) NOT NULL DEFAULT 0,
  `randomize_answers` tinyint(1) NOT NULL DEFAULT 1,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `play_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `rating_avg` decimal(3,2) NOT NULL DEFAULT 0.00,
  `rating_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `version` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quiz_collaborators`
--

CREATE TABLE `quiz_collaborators` (
  `quiz_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `permission` enum('view','edit','admin') NOT NULL DEFAULT 'edit',
  `invited_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Co-autores de un quiz';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quiz_ratings`
--

CREATE TABLE `quiz_ratings` (
  `quiz_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `stars` tinyint(3) UNSIGNED NOT NULL DEFAULT 5 COMMENT '1 a 5',
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quiz_tags`
--

CREATE TABLE `quiz_tags` (
  `quiz_id` bigint(20) UNSIGNED NOT NULL,
  `tag_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reports`
--

CREATE TABLE `reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reporter_id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('quiz','question','user','answer') NOT NULL,
  `target_id` bigint(20) UNSIGNED NOT NULL,
  `reason` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL COMMENT 'superadmin | admin | host | player',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Roles del sistema';

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'superadmin', 'Acceso total al sistema', '2026-05-20 02:24:33'),
(2, 'admin', 'Administrador con permisos elevados', '2026-05-20 02:24:33'),
(3, 'host', 'Puede crear y dirigir quizzes', '2026-05-20 02:24:33'),
(4, 'player', 'Jugador estándar', '2026-05-20 02:24:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(128) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Sesiones de PHP (tipo Laravel)';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `settings`
--

CREATE TABLE `settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `group` varchar(60) NOT NULL DEFAULT 'general',
  `key` varchar(120) NOT NULL,
  `value` text DEFAULT NULL,
  `type` enum('string','integer','boolean','json','array') NOT NULL DEFAULT 'string',
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Volcado de datos para la tabla `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `is_public`, `updated_at`) VALUES
(1, 'general', 'app_name', 'Quizzi', 'string', 1, '2026-05-20 02:24:33'),
(2, 'general', 'app_url', 'https://quizzi.app', 'string', 1, '2026-05-20 02:24:33'),
(3, 'general', 'maintenance_mode', '0', 'boolean', 0, '2026-05-20 02:24:33'),
(4, 'game', 'default_time_limit', '30', 'integer', 1, '2026-05-20 02:24:33'),
(5, 'game', 'max_game_code_age', '86400', 'integer', 0, '2026-05-20 02:24:33'),
(6, 'game', 'max_players_free', '10', 'integer', 1, '2026-05-20 02:24:33'),
(7, 'game', 'game_code_length', '6', 'integer', 0, '2026-05-20 02:24:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tags`
--

CREATE TABLE `tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL,
  `slug` varchar(70) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `teams`
--

CREATE TABLE `teams` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_session_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `color_hex` char(7) DEFAULT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 3 COMMENT 'FK → roles',
  `username` varchar(60) NOT NULL,
  `email` varchar(180) NOT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'bcrypt / argon2',
  `display_name` varchar(100) DEFAULT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `country_code` char(2) DEFAULT NULL,
  `locale` varchar(10) NOT NULL DEFAULT 'es',
  `timezone` varchar(50) NOT NULL DEFAULT 'UTC',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `ban_reason` varchar(500) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL COMMENT 'Soft delete'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Tabla principal de usuarios';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_achievements`
--

CREATE TABLE `user_achievements` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `achievement_id` int(10) UNSIGNED NOT NULL,
  `game_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_oauth`
--

CREATE TABLE `user_oauth` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(30) NOT NULL COMMENT 'google | facebook | github',
  `provider_uid` varchar(255) NOT NULL,
  `access_token` text DEFAULT NULL,
  `refresh_token` text DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Login social OAuth2';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_stats`
--

CREATE TABLE `user_stats` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `total_games` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_wins` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_correct` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_wrong` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_points` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `best_streak` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `quizzes_created` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `xp` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `level` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_subscriptions`
--

CREATE TABLE `user_subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` tinyint(3) UNSIGNED NOT NULL,
  `status` enum('active','trialing','past_due','cancelled','expired') NOT NULL DEFAULT 'active',
  `trial_ends_at` datetime DEFAULT NULL,
  `current_period_start` datetime NOT NULL,
  `current_period_end` datetime NOT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `external_id` varchar(255) DEFAULT NULL COMMENT 'ID en Stripe / PayPal',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ach_code` (`code`);

--
-- Indices de la tabla `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_al_user` (`user_id`),
  ADD KEY `idx_al_action` (`action`),
  ADD KEY `idx_al_model` (`model_type`,`model_id`);

--
-- Indices de la tabla `answer_options`
--
ALTER TABLE `answer_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ao_question` (`question_id`);

--
-- Indices de la tabla `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_slug` (`slug`),
  ADD KEY `idx_categories_parent` (`parent_id`);

--
-- Indices de la tabla `friendships`
--
ALTER TABLE `friendships`
  ADD PRIMARY KEY (`user_id`,`friend_id`),
  ADD KEY `fk_fr_friend` (`friend_id`);

--
-- Indices de la tabla `game_invitations`
--
ALTER TABLE `game_invitations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_inv_token` (`token`),
  ADD KEY `idx_inv_session` (`game_session_id`),
  ADD KEY `fk_inv_by` (`invited_by`);

--
-- Indices de la tabla `game_participants`
--
ALTER TABLE `game_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_gp_session_nick` (`game_session_id`,`nickname`),
  ADD KEY `idx_gp_session` (`game_session_id`),
  ADD KEY `idx_gp_user` (`user_id`),
  ADD KEY `idx_gp_team` (`team_id`);

--
-- Indices de la tabla `game_questions`
--
ALTER TABLE `game_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_gq_session` (`game_session_id`),
  ADD KEY `idx_gq_question` (`question_id`);

--
-- Indices de la tabla `game_sessions`
--
ALTER TABLE `game_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_game_code` (`game_code`),
  ADD KEY `idx_gs_quiz` (`quiz_id`),
  ADD KEY `idx_gs_host` (`host_id`),
  ADD KEY `idx_gs_status` (`status`);

--
-- Indices de la tabla `leaderboards`
--
ALTER TABLE `leaderboards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lb_quiz` (`quiz_id`),
  ADD KEY `idx_lb_user` (`user_id`),
  ADD KEY `idx_lb_period` (`period`,`period_key`),
  ADD KEY `fk_lb_session` (`game_session_id`);

--
-- Indices de la tabla `media_files`
--
ALTER TABLE `media_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mf_owner` (`owner_id`);

--
-- Indices de la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user` (`user_id`,`is_read`);

--
-- Indices de la tabla `participant_powerups`
--
ALTER TABLE `participant_powerups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pp_participant` (`participant_id`),
  ADD KEY `fk_pp_type` (`powerup_type_id`),
  ADD KEY `fk_pp_gq` (`game_question_id`);

--
-- Indices de la tabla `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pr_user` (`user_id`),
  ADD KEY `idx_pr_token` (`token_hash`);

--
-- Indices de la tabla `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_plans_code` (`code`);

--
-- Indices de la tabla `player_responses`
--
ALTER TABLE `player_responses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pr_gq_participant` (`game_question_id`,`participant_id`),
  ADD KEY `idx_pr_gq` (`game_question_id`),
  ADD KEY `idx_pr_participant` (`participant_id`),
  ADD KEY `fk_pr_option` (`answer_option_id`);

--
-- Indices de la tabla `player_response_options`
--
ALTER TABLE `player_response_options`
  ADD PRIMARY KEY (`response_id`,`answer_option_id`),
  ADD KEY `fk_pro_option` (`answer_option_id`);

--
-- Indices de la tabla `powerup_types`
--
ALTER TABLE `powerup_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pu_code` (`code`);

--
-- Indices de la tabla `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_questions_quiz` (`quiz_id`),
  ADD KEY `idx_questions_type` (`type_id`);

--
-- Indices de la tabla `question_types`
--
ALTER TABLE `question_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_qt_code` (`code`);

--
-- Indices de la tabla `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_quizzes_slug` (`slug`),
  ADD KEY `idx_quizzes_owner` (`owner_id`),
  ADD KEY `idx_quizzes_category` (`category_id`),
  ADD KEY `idx_quizzes_public` (`is_public`,`is_published`);

--
-- Indices de la tabla `quiz_collaborators`
--
ALTER TABLE `quiz_collaborators`
  ADD PRIMARY KEY (`quiz_id`,`user_id`),
  ADD KEY `fk_qc_user` (`user_id`);

--
-- Indices de la tabla `quiz_ratings`
--
ALTER TABLE `quiz_ratings`
  ADD PRIMARY KEY (`quiz_id`,`user_id`),
  ADD KEY `fk_qr_user` (`user_id`);

--
-- Indices de la tabla `quiz_tags`
--
ALTER TABLE `quiz_tags`
  ADD PRIMARY KEY (`quiz_id`,`tag_id`),
  ADD KEY `fk_qt_tag` (`tag_id`);

--
-- Indices de la tabla `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reports_type` (`type`,`target_id`),
  ADD KEY `idx_reports_status` (`status`),
  ADD KEY `fk_reports_reporter` (`reporter_id`),
  ADD KEY `fk_reports_resolver` (`resolved_by`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_name` (`name`);

--
-- Indices de la tabla `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sessions_user` (`user_id`),
  ADD KEY `idx_sessions_last_activity` (`last_activity`);

--
-- Indices de la tabla `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_settings_key` (`group`,`key`);

--
-- Indices de la tabla `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tags_slug` (`slug`);

--
-- Indices de la tabla `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teams_session` (`game_session_id`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `idx_users_role` (`role_id`),
  ADD KEY `idx_users_active` (`is_active`);

--
-- Indices de la tabla `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`user_id`,`achievement_id`),
  ADD KEY `fk_ua_achievement` (`achievement_id`),
  ADD KEY `fk_ua_session` (`game_session_id`);

--
-- Indices de la tabla `user_oauth`
--
ALTER TABLE `user_oauth`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_oauth_provider_uid` (`provider`,`provider_uid`),
  ADD KEY `idx_oauth_user` (`user_id`);

--
-- Indices de la tabla `user_stats`
--
ALTER TABLE `user_stats`
  ADD PRIMARY KEY (`user_id`);

--
-- Indices de la tabla `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sub_user` (`user_id`),
  ADD KEY `idx_sub_status` (`status`),
  ADD KEY `fk_sub_plan` (`plan_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `answer_options`
--
ALTER TABLE `answer_options`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `game_invitations`
--
ALTER TABLE `game_invitations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `game_participants`
--
ALTER TABLE `game_participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `game_questions`
--
ALTER TABLE `game_questions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `game_sessions`
--
ALTER TABLE `game_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `leaderboards`
--
ALTER TABLE `leaderboards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `media_files`
--
ALTER TABLE `media_files`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `participant_powerups`
--
ALTER TABLE `participant_powerups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `plans`
--
ALTER TABLE `plans`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `player_responses`
--
ALTER TABLE `player_responses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `powerup_types`
--
ALTER TABLE `powerup_types`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `questions`
--
ALTER TABLE `questions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `question_types`
--
ALTER TABLE `question_types`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reports`
--
ALTER TABLE `reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `teams`
--
ALTER TABLE `teams`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `user_oauth`
--
ALTER TABLE `user_oauth`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `activity_log`
--
ALTER TABLE `activity_log`
  ADD CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `answer_options`
--
ALTER TABLE `answer_options`
  ADD CONSTRAINT `fk_ao_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `friendships`
--
ALTER TABLE `friendships`
  ADD CONSTRAINT `fk_fr_friend` FOREIGN KEY (`friend_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `game_invitations`
--
ALTER TABLE `game_invitations`
  ADD CONSTRAINT `fk_inv_by` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_inv_session` FOREIGN KEY (`game_session_id`) REFERENCES `game_sessions` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `game_participants`
--
ALTER TABLE `game_participants`
  ADD CONSTRAINT `fk_gp_session` FOREIGN KEY (`game_session_id`) REFERENCES `game_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_gp_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_gp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `game_questions`
--
ALTER TABLE `game_questions`
  ADD CONSTRAINT `fk_gq_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`),
  ADD CONSTRAINT `fk_gq_session` FOREIGN KEY (`game_session_id`) REFERENCES `game_sessions` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `game_sessions`
--
ALTER TABLE `game_sessions`
  ADD CONSTRAINT `fk_gs_host` FOREIGN KEY (`host_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_gs_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`);

--
-- Filtros para la tabla `leaderboards`
--
ALTER TABLE `leaderboards`
  ADD CONSTRAINT `fk_lb_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lb_session` FOREIGN KEY (`game_session_id`) REFERENCES `game_sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_lb_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `media_files`
--
ALTER TABLE `media_files`
  ADD CONSTRAINT `fk_mf_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `participant_powerups`
--
ALTER TABLE `participant_powerups`
  ADD CONSTRAINT `fk_pp_gq` FOREIGN KEY (`game_question_id`) REFERENCES `game_questions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pp_participant` FOREIGN KEY (`participant_id`) REFERENCES `game_participants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pp_type` FOREIGN KEY (`powerup_type_id`) REFERENCES `powerup_types` (`id`);

--
-- Filtros para la tabla `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `player_responses`
--
ALTER TABLE `player_responses`
  ADD CONSTRAINT `fk_pr_gq` FOREIGN KEY (`game_question_id`) REFERENCES `game_questions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pr_option` FOREIGN KEY (`answer_option_id`) REFERENCES `answer_options` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pr_participant` FOREIGN KEY (`participant_id`) REFERENCES `game_participants` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `player_response_options`
--
ALTER TABLE `player_response_options`
  ADD CONSTRAINT `fk_pro_option` FOREIGN KEY (`answer_option_id`) REFERENCES `answer_options` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pro_response` FOREIGN KEY (`response_id`) REFERENCES `player_responses` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `fk_questions_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_questions_type` FOREIGN KEY (`type_id`) REFERENCES `question_types` (`id`);

--
-- Filtros para la tabla `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `fk_quizzes_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_quizzes_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `quiz_collaborators`
--
ALTER TABLE `quiz_collaborators`
  ADD CONSTRAINT `fk_qc_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `quiz_ratings`
--
ALTER TABLE `quiz_ratings`
  ADD CONSTRAINT `fk_qr_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `quiz_tags`
--
ALTER TABLE `quiz_tags`
  ADD CONSTRAINT `fk_qt_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qt_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_reports_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `teams`
--
ALTER TABLE `teams`
  ADD CONSTRAINT `fk_teams_session` FOREIGN KEY (`game_session_id`) REFERENCES `game_sessions` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `fk_ua_achievement` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`),
  ADD CONSTRAINT `fk_ua_session` FOREIGN KEY (`game_session_id`) REFERENCES `game_sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `user_oauth`
--
ALTER TABLE `user_oauth`
  ADD CONSTRAINT `fk_oauth_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `user_stats`
--
ALTER TABLE `user_stats`
  ADD CONSTRAINT `fk_us_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  ADD CONSTRAINT `fk_sub_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`),
  ADD CONSTRAINT `fk_sub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
