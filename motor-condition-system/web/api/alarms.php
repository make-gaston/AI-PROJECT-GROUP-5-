<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_api_login();
header('Content-Type: application/json; charset=utf-8');
$stmt = $pdo->prepare("SELECT a.id,a.ts_utc,a.severity,a.message,a.acknowledged_at,u.username AS acknowledged_by FROM alarms a JOIN devices d ON d.id=a.device_id LEFT JOIN users u ON u.id=a.acknowledged_by WHERE d.name=:device ORDER BY (a.acknowledged_at IS NULL) DESC,a.ts_utc DESC LIMIT 200");
$stmt->execute(['device' => 'ESP32-01']);
echo json_encode($stmt->fetchAll(), JSON_THROW_ON_ERROR);
