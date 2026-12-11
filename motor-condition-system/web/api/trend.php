<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_api_login();
header('Content-Type: application/json; charset=utf-8');
$range = $_GET['range'] ?? '15m';
$ranges = ['15m' => 15, '1h' => 60, '24h' => 1440];
if (!is_string($range) || !isset($ranges[$range])) {
    http_response_code(400); echo json_encode(['error' => 'Invalid time range']); exit;
}
$stmt = $pdo->prepare(
    "SELECT s.type, r.ts_utc, r.value, r.quality
     FROM readings r JOIN sensors s ON s.id=r.sensor_id JOIN devices d ON d.id=s.device_id
     WHERE d.name=:device AND r.ts_utc >= UTC_TIMESTAMP(3) - INTERVAL :minutes MINUTE
     ORDER BY r.ts_utc"
);
$stmt->bindValue(':device', 'ESP32-01');
$stmt->bindValue(':minutes', $ranges[$range], PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();
$result = ['temperature' => [], 'vibration' => [], 'stats' => []];
foreach (['temperature', 'vibration'] as $type) {
    $values = array_values(array_map(static fn($r) => (float) $r['value'], array_filter($rows, static fn($r) => $r['type'] === $type && $r['quality'] === 'GOOD')));
    $result['stats'][$type] = $values ? ['min' => min($values), 'max' => max($values), 'avg' => array_sum($values) / count($values)] : null;
}
foreach ($rows as $row) {
    if ($row['quality'] === 'GOOD') {
        $result[$row['type']][] = ['ts_utc' => $row['ts_utc'], 'value' => (float) $row['value']];
    }
}
echo json_encode($result, JSON_THROW_ON_ERROR);
