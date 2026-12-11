<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/web/index.php');
$webPosition = strpos($scriptPath, '/web/');
$webPrefix = $webPosition === false ? '' : substr($scriptPath, 0, $webPosition);
if (!defined('WEB_BASE_URL')) {
    define('WEB_BASE_URL', $webPrefix . '/web');
}

require_once __DIR__ . '/../config/db.php';

const SESSION_TIMEOUT_SECONDS = 1800;
const LOGIN_ATTEMPT_LIMIT = 5;

function audit(PDO $pdo, ?int $userId, string $action, string $detail): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO audit_log (user_id, action, detail, ip, ts_utc)
         VALUES (:user_id, :action, :detail, :ip, UTC_TIMESTAMP(3))'
    );
    $stmt->execute([
        'user_id' => $userId,
        'action' => $action,
        'detail' => mb_substr($detail, 0, 1000),
        'ip' => mb_substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45),
    ]);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
}

function require_login(): void
{
    global $pdo;
    if (empty($_SESSION['user_id']) || empty($_SESSION['last_activity'])) {
        header('Location: ' . WEB_BASE_URL . '/login.php');
        exit;
    }
    if (time() - (int) $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . WEB_BASE_URL . '/login.php?timeout=1');
        exit;
    }
    $stmt = $pdo->prepare('SELECT is_active, role FROM users WHERE id = :id');
    $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !$user['is_active']) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . WEB_BASE_URL . '/login.php');
        exit;
    }
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
}

function require_role(string $role): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function require_api_login(?string $role = null): void
{
    global $pdo;
    if (empty($_SESSION['user_id']) || empty($_SESSION['last_activity'])
        || time() - (int) $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
    $stmt = $pdo->prepare('SELECT is_active, role FROM users WHERE id = :id');
    $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !$user['is_active']) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
}
