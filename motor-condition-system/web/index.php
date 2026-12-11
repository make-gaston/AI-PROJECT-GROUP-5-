<?php
declare(strict_types=1);
require_once __DIR__ . '/auth/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . WEB_BASE_URL . '/pages/dashboard.php');
} else {
    header('Location: ' . WEB_BASE_URL . '/login.php');
}
exit;
