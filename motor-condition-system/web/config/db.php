<?php
declare(strict_types=1);

$host = getenv('MOTOR_DB_HOST') ?: '127.0.0.1';
$port = getenv('MOTOR_DB_PORT') ?: '3306';
$name = getenv('MOTOR_DB_NAME') ?: 'motor_condition';
$user = getenv('MOTOR_DB_USER') ?: 'root';
$password = getenv('MOTOR_DB_PASSWORD');
if ($password === false) {
    $password = '';
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Motor Monitor database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Database connection unavailable. Check the local MySQL service and MOTOR_DB_* settings.');
}
