<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_role('admin');
$pageTitle = 'User management';
$activePage = 'users';
$pageContent = __DIR__ . '/users_content.php';
$pageScript = 'users.js';
require __DIR__ . '/_layout.php';
