<?php

/**
 * ============================================================
 *  QUIZZI — Configuración de Base de Datos
 *  config.php
 *
 *  ⚠  Agregar a .gitignore — nunca subir credenciales.
 * ============================================================
 */

declare(strict_types=1);

// ============================================================
// 0. CARGAR ARCHIVO .env (si existe)
// ============================================================

$env_file = __DIR__ . '/.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') === false || strpos($line, '#') === 0) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if (!getenv($key)) {
            putenv("$key=$value");
        }
    }
}

// ============================================================
// 1. CABECERAS GLOBALES
//    Compatibilidad con AJAX, Fetch API, formularios, apps
//    móviles y cualquier cliente HTTP.
// ============================================================

// Origen permitido (* = todos | o dominio específico en prod)
$allowed_origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

header('Access-Control-Allow-Origin: '    . $allowed_origin);
header('Access-Control-Allow-Methods: '   . 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: '   . 'Content-Type, Authorization, X-Requested-With, Accept, Origin, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 86400');           // cachea preflight 24 h
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Responde el preflight de CORS y termina
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}


// ============================================================
// 2. ENTORNO
// ============================================================

define('DB_ENV', getenv('APP_ENV') ?: 'local');   // local | production

// En producción apaga los errores en pantalla
if (DB_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(0);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}


// ============================================================
// 3. CREDENCIALES
// ============================================================

define('DB_HOST',     getenv('DB_HOST')     ?: 'localhost');
define('DB_PORT',     getenv('DB_PORT')     ?: '3306');
define('DB_NAME',     getenv('DB_DATABASE') ?: 'inuedusv_quizz');
define('DB_USER',     getenv('DB_USERNAME') ?: 'inuedusv_quizz');
define('DB_PASS',     getenv('DB_PASSWORD') ?: 'USULUTAN2026');
define('DB_CHARSET',  'utf8mb4');
define('DB_COLLATION','utf8mb4_unicode_ci');


// ============================================================
// 4. CONEXIÓN PDO (recomendada — previene SQL injection)
// ============================================================

function db_pdo(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;   // reutiliza la misma instancia (singleton)
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,        // consultas reales preparadas
        PDO::ATTR_PERSISTENT         => false,
        PDO::ATTR_TIMEOUT            => 5,
        PDO::MYSQL_ATTR_INIT_COMMAND =>
            'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci,
                 time_zone = "+00:00",
                 sql_mode  = "STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO"',
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        quizzi_db_error('PDO connection failed', $e->getMessage());
    }

    return $pdo;
}


// ============================================================
// 5. CONEXIÓN MYSQLI (compatibilidad con código legado)
// ============================================================

function db_mysqli(): mysqli
{
    static $mysqli = null;

    if ($mysqli !== null) {
        return $mysqli;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
        $mysqli->set_charset(DB_CHARSET);
        $mysqli->query("SET time_zone = '+00:00'");
        $mysqli->query("SET collation_connection = '" . DB_COLLATION . "'");
    } catch (mysqli_sql_exception $e) {
        quizzi_db_error('MySQLi connection failed', $e->getMessage());
    }

    return $mysqli;
}


// ============================================================
// 6. HELPERS DE PETICIÓN HTTP
//    Detecta el tipo de request y parsea el body correcto.
// ============================================================

/**
 * Devuelve el método HTTP normalizado.
 */
function http_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/**
 * ¿La petición viene de AJAX / Fetch API?
 */
function is_ajax(): bool
{
    return (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
         strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        ||
        (isset($_SERVER['HTTP_ACCEPT']) &&
         str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
    );
}

/**
 * Lee y parsea el body de la petición según su Content-Type.
 * Compatible con: JSON, form-data, x-www-form-urlencoded, XML.
 *
 * @return array<string, mixed>
 */
function request_body(): array
{
    $content_type = $_SERVER['CONTENT_TYPE'] ?? '';

    // ── JSON / Fetch API / AJAX ──────────────────────────────
    if (str_contains($content_type, 'application/json')) {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        return is_array($data) ? $data : [];
    }

    // ── multipart/form-data (formularios con archivos) ───────
    if (str_contains($content_type, 'multipart/form-data')) {
        return array_merge($_POST, $_FILES);
    }

    // ── application/x-www-form-urlencoded (formulario clásico)
    if (str_contains($content_type, 'application/x-www-form-urlencoded')) {
        return $_POST;
    }

    // ── PUT / PATCH / DELETE con body urlencoded ─────────────
    if (in_array(http_method(), ['PUT', 'PATCH', 'DELETE'])) {
        $raw = file_get_contents('php://input');
        parse_str($raw, $parsed);
        return $parsed;
    }

    // ── XML ──────────────────────────────────────────────────
    if (str_contains($content_type, 'application/xml') ||
        str_contains($content_type, 'text/xml')) {
        $raw = file_get_contents('php://input');
        $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA);
        return $xml ? json_decode(json_encode($xml), true) : [];
    }

    // ── Fallback: intenta leer como JSON crudo ───────────────
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $data = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return is_array($data) ? $data : [];
        }
    }

    return $_REQUEST;
}

/**
 * Combina GET + body (POST/PUT/PATCH/DELETE) en un solo array.
 *
 * @return array<string, mixed>
 */
function request_all(): array
{
    return array_merge($_GET, request_body());
}

/**
 * Obtiene un parámetro de la petición con valor por defecto.
 *
 * @param  mixed $default
 * @return mixed
 */
function request_input(string $key, mixed $default = null): mixed
{
    return request_all()[$key] ?? $default;
}


// ============================================================
// 7. RESPUESTAS JSON ESTÁNDAR
//    Mismo formato para todas las respuestas de la API,
//    sea AJAX, Fetch, app móvil o Postman.
// ============================================================

/**
 * Envía una respuesta JSON y termina la ejecución.
 *
 * @param mixed $data
 */
function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode([
        'status'  => $status >= 200 && $status < 300 ? 'success' : 'error',
        'code'    => $status,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Respuesta de éxito.
 *
 * @param mixed $data
 */
function json_ok(mixed $data = null, string $message = 'OK', int $status = 200): never
{
    http_response_code($status);
    echo json_encode([
        'status'  => 'success',
        'code'    => $status,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Respuesta de error.
 */
function json_error(string $message, int $status = 400, mixed $errors = null): never
{
    http_response_code($status);
    echo json_encode([
        'status'  => 'error',
        'code'    => $status,
        'message' => $message,
        'errors'  => $errors,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}


// ============================================================
// 8. MANEJO DE ERRORES DE BD
// ============================================================

/**
 * Loguea el error y responde JSON — nunca expone detalles en prod.
 */
function quizzi_db_error(string $context, string $detail): never
{
    // Log interno siempre
    $log_dir = __DIR__ . '/storage/logs';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    $entry = sprintf(
        "[%s] [%s] %s — %s\n",
        date('Y-m-d H:i:s'),
        DB_ENV,
        $context,
        $detail
    );
    @file_put_contents($log_dir . '/db_errors.log', $entry, FILE_APPEND | LOCK_EX);

    // Respuesta al cliente
    if (DB_ENV === 'production') {
        json_error('Error de conexión con la base de datos.', 500);
    }

    json_error($context . ': ' . $detail, 500);
}

/**
 * Captura excepciones de PDO y las convierte en respuestas JSON.
 * Úsalo en tus controladores: quizzi_try(fn() => ... );
 *
 * @param callable $fn
 * @return mixed
 */
function quizzi_try(callable $fn): mixed
{
    try {
        return $fn();
    } catch (PDOException $e) {
        quizzi_db_error('PDO Exception', $e->getMessage());
    } catch (mysqli_sql_exception $e) {
        quizzi_db_error('MySQLi Exception', $e->getMessage());
    } catch (JsonException $e) {
        json_error('JSON inválido en el cuerpo de la petición: ' . $e->getMessage(), 422);
    } catch (Throwable $e) {
        quizzi_db_error('Unexpected error', $e->getMessage());
    }
}


// ============================================================
// 9. VERIFICACIÓN DE CONEXIÓN (solo en entorno local)
// ============================================================

if (DB_ENV === 'local' && (getenv('DB_CHECK') === 'true')) {
    quizzi_try(function () {
        $pdo  = db_pdo();
        $row  = $pdo->query('SELECT VERSION() AS v, NOW() AS t')->fetch();
        json_ok([
            'db_host'    => DB_HOST,
            'db_name'    => DB_NAME,
            'db_version' => $row['v'],
            'server_time'=> $row['t'],
            'driver'     => 'PDO',
        ], 'Conexión exitosa');
    });
}