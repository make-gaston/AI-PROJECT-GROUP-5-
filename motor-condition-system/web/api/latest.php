<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_api_login();
header('Content-Type: application/json; charset=utf-8');
$stmt = $pdo->prepare(
    "SELECT d.id AS device_id, d.name AS device,
      (SELECT r.value FROM readings r JOIN sensors s ON s.id=r.sensor_id WHERE s.device_id=d.id AND s.type='temperature' ORDER BY r.ts_utc DESC,r.id DESC LIMIT 1) AS temp_c,
      (SELECT r.ts_utc FROM readings r JOIN sensors s ON s.id=r.sensor_id WHERE s.device_id=d.id AND s.type='temperature' ORDER BY r.ts_utc DESC,r.id DESC LIMIT 1) AS temp_ts,
      (SELECT r.quality FROM readings r JOIN sensors s ON s.id=r.sensor_id WHERE s.device_id=d.id AND s.type='temperature' ORDER BY r.ts_utc DESC,r.id DESC LIMIT 1) AS temp_quality,
      (SELECT r.value FROM readings r JOIN sensors s ON s.id=r.sensor_id WHERE s.device_id=d.id AND s.type='vibration' ORDER BY r.ts_utc DESC,r.id DESC LIMIT 1) AS vib_count,
      (SELECT r.ts_utc FROM readings r JOIN sensors s ON s.id=r.sensor_id WHERE s.device_id=d.id AND s.type='vibration' ORDER BY r.ts_utc DESC,r.id DESC LIMIT 1) AS vib_ts,
      (SELECT r.quality FROM readings r JOIN sensors s ON s.id=r.sensor_id WHERE s.device_id=d.id AND s.type='vibration' ORDER BY r.ts_utc DESC,r.id DESC LIMIT 1) AS vib_quality,
      (SELECT p.predicted_label FROM predictions p WHERE p.device_id=d.id ORDER BY p.ts_utc DESC,p.id DESC LIMIT 1) AS predicted_label,
      (SELECT p.confidence FROM predictions p WHERE p.device_id=d.id ORDER BY p.ts_utc DESC,p.id DESC LIMIT 1) AS confidence,
      (SELECT p.ts_utc FROM predictions p WHERE p.device_id=d.id ORDER BY p.ts_utc DESC,p.id DESC LIMIT 1) AS prediction_ts,
      (SELECT p.model_version FROM predictions p WHERE p.device_id=d.id ORDER BY p.ts_utc DESC,p.id DESC LIMIT 1) AS model_version
     FROM devices d WHERE d.name=:device"
);
$stmt->execute(['device' => 'ESP32-01']);
$data = $stmt->fetch();
if (!$data) {
    http_response_code(404);
    echo json_encode(['error' => 'Configured device not found']);
    exit;
}
$cutoff = time() - 10;
foreach (['temp', 'vib'] as $tag) {
    $timestamp = $data[$tag . '_ts'] ? strtotime($data[$tag . '_ts'] . ' UTC') : false;
    if (!$timestamp || $timestamp < $cutoff) {
        $data[$tag . '_quality'] = 'STALE';
    }
}
$predictionTime = $data['prediction_ts'] ? strtotime($data['prediction_ts'] . ' UTC') : false;
if (!$predictionTime || $predictionTime < $cutoff) {
    $data['predicted_label'] = 'UNCERTAIN';
    $data['confidence'] = null;
}
echo json_encode($data, JSON_THROW_ON_ERROR);
