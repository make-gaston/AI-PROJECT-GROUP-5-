<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required']);
    exit;
}
verify_csrf();
try {
    $payload = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request body']);
    exit;
}
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request body']);
    exit;
}

$ip = mb_substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
$rateLimit = $pdo->prepare(
    "SELECT COUNT(*) FROM audit_log
     WHERE ip=:ip AND action='signup_attempt'
       AND ts_utc >= UTC_TIMESTAMP(3)-INTERVAL 15 MINUTE"
);
$rateLimit->execute(['ip' => $ip]);
if ((int) $rateLimit->fetchColumn() >= LOGIN_ATTEMPT_LIMIT) {
    audit($pdo, null, 'signup_blocked', 'Rate-limited registration attempt');
    http_response_code(429);
    echo json_encode(['error' => 'Too many registration attempts. Try again in 15 minutes.']);
    exit;
}
audit($pdo, null, 'signup_attempt', 'Self-service operator registration attempt');

$usernameValue = $payload['username'] ?? null;
$password = $payload['password'] ?? null;
$passwordConfirm = $payload['password_confirm'] ?? null;
if (!is_string($usernameValue) || !is_string($password) || !is_string($passwordConfirm)) {
    http_response_code(400);
    echo json_encode(['error' => 'Username and passwords are required']);
    exit;
}
$username = trim($usernameValue);
if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $username)) {
    http_response_code(400);
    echo json_encode(['error' => 'Username must be 3–80 letters, numbers, dots, underscores, or hyphens']);
    exit;
}
if (strlen($password) < 12 || strlen($password) > 128) {
    http_response_code(400);
    echo json_encode(['error' => 'Password must be between 12 and 128 characters']);
    exit;
}
if (!hash_equals($password, $passwordConfirm)) {
    http_response_code(400);
    echo json_encode(['error' => 'Passwords do not match']);
    exit;
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        "INSERT INTO users (username,password_hash,role,is_active)
         VALUES (:username,:password_hash,'operator',1)"
    );
    $stmt->execute([
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $userId = (int) $pdo->lastInsertId();
    audit($pdo, $userId, 'signup', 'Self-service operator account created');
    $pdo->commit();
    http_response_code(201);
    echo json_encode(['ok' => true]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($exception->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['error' => 'That username is already in use']);
        exit;
    }
    throw $exception;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}
