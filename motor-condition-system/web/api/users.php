<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_api_login('admin');
header('Content-Type: application/json; charset=utf-8');

function active_admins(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1 ORDER BY id FOR UPDATE");
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function another_active_admin_exists(PDO $pdo, int $changingUserId): bool
{
    $admins = active_admins($pdo);
    return count(array_diff($admins, [$changingUserId])) > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $users = $pdo->query('SELECT id,username,role,is_active,created_at FROM users ORDER BY username')->fetchAll();
    echo json_encode($users, JSON_THROW_ON_ERROR);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'GET or POST required']);
    exit;
}

verify_csrf();
try {
    $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON body']);
    exit;
}
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON body']);
    exit;
}

if (($body['action'] ?? '') === 'set_active') {
    $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $active = $body['is_active'] ?? null;
    if (!$id || !is_bool($active) || ($id === (int) $_SESSION['user_id'] && !$active)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid user status change']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id,role,is_active FROM users WHERE id=:id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $target = $stmt->fetch();
        if (!$target) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            exit;
        }
        if ($target['role'] === 'admin' && $target['is_active'] && !$active) {
            if (!another_active_admin_exists($pdo, $id)) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode(['error' => 'At least one other active admin must remain']);
                exit;
            }
        }
        if ((bool) $target['is_active'] === $active) {
            $pdo->commit();
            echo json_encode(['ok' => true, 'unchanged' => true]);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE users SET is_active=:active WHERE id=:id');
        $stmt->execute(['active' => (int) $active, 'id' => $id]);
        audit($pdo, (int) $_SESSION['user_id'], 'user_status_changed', 'Set user id ' . $id . ' active=' . ($active ? '1' : '0'));
        $pdo->commit();
        echo json_encode(['ok' => true]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    exit;
}

if (($body['action'] ?? '') === 'update') {
    $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $usernameValue = $body['username'] ?? null;
    $role = $body['role'] ?? null;
    $password = $body['password'] ?? '';
    if (!$id || !is_string($usernameValue) || !is_string($role) || !is_string($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid credential update']);
        exit;
    }
    $username = trim($usernameValue);
    if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $username)
        || !in_array($role, ['admin', 'operator'], true)
        || ($password !== '' && strlen($password) < 12)) {
        http_response_code(400);
        echo json_encode(['error' => 'Username, role, or password is invalid. New passwords must be at least 12 characters.']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id,username,role,is_active FROM users WHERE id=:id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $target = $stmt->fetch();
        if (!$target) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            exit;
        }

        if ($target['role'] === 'admin' && $target['is_active'] && $role !== 'admin') {
            if (!another_active_admin_exists($pdo, $id)) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode(['error' => 'At least one other active admin must remain']);
                exit;
            }
        }

        $changed = [];
        if ($username !== $target['username']) {
            $changed[] = 'username';
        }
        if ($role !== $target['role']) {
            $changed[] = 'role';
        }
        if ($password !== '') {
            $changed[] = 'password';
        }
        if (!$changed) {
            $pdo->commit();
            echo json_encode(['ok' => true, 'unchanged' => true]);
            exit;
        }

        $sql = 'UPDATE users SET username=:username,role=:role';
        $params = ['username' => $username, 'role' => $role, 'id' => $id];
        if ($password !== '') {
            $sql .= ',password_hash=:password_hash';
            $params['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id=:id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        audit($pdo, (int) $_SESSION['user_id'], 'user_credentials_changed', 'Updated user id ' . $id . ': ' . implode(', ', $changed));
        $pdo->commit();

        if ($id === (int) $_SESSION['user_id']) {
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
        }
        echo json_encode(['ok' => true]);
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['error' => 'Username already exists']);
            exit;
        }
        throw $exception;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    exit;
}

$usernameValue = $body['username'] ?? null;
$password = $body['password'] ?? null;
$role = $body['role'] ?? null;
if (!is_string($usernameValue) || !is_string($password) || !is_string($role)) {
    http_response_code(400);
    echo json_encode(['error' => 'Username, password, or role is invalid']);
    exit;
}
$username = trim($usernameValue);
if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $username)
    || strlen($password) < 12
    || !in_array($role, ['admin', 'operator'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Username, 12-character password, or role is invalid']);
    exit;
}
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO users (username,password_hash,role,is_active) VALUES (:username,:hash,:role,1)');
    $stmt->execute(['username' => $username, 'hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
    audit($pdo, (int) $_SESSION['user_id'], 'user_created', 'Created ' . $role . ' account ' . $username);
    $pdo->commit();
    http_response_code(201);
    echo json_encode(['ok' => true]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($exception->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['error' => 'Username already exists']);
        exit;
    }
    throw $exception;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}
