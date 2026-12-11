<?php
declare(strict_types=1);
require_once __DIR__ . '/auth/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}
verify_csrf();
if (!empty($_SESSION['user_id'])) {
    audit($pdo, (int) $_SESSION['user_id'], 'logout', 'User logged out');
}
$_SESSION = [];
session_destroy();
header('Location: ' . WEB_BASE_URL . '/login.php');
exit;
