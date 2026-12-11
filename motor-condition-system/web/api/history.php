<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_api_login();
$type = $_GET['type'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';
if (!in_array($type, ['all', 'readings', 'predictions'], true)) {
    http_response_code(400); header('Content-Type: application/json'); echo json_encode(['error' => 'Invalid type']); exit;
}
if (!in_array($sort, ['newest', 'oldest', 'value_asc', 'value_desc'], true)) {
    http_response_code(400); header('Content-Type: application/json'); echo json_encode(['error' => 'Invalid sort']); exit;
}
$limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]) ?: 200;
$items = [];
if ($type !== 'predictions') {
    $stmt = $pdo->prepare("SELECT r.ts_utc,'reading' AS kind,s.tag,r.value,r.quality AS detail FROM readings r JOIN sensors s ON s.id=r.sensor_id JOIN devices d ON d.id=s.device_id WHERE d.name=:device ORDER BY r.ts_utc DESC,r.id DESC LIMIT :limit");
    $stmt->bindValue(':device', 'ESP32-01'); $stmt->bindValue(':limit', $limit, PDO::PARAM_INT); $stmt->execute();
    $items = array_merge($items, $stmt->fetchAll());
}
if ($type !== 'readings') {
    $stmt = $pdo->prepare("SELECT p.ts_utc,'prediction' AS kind,p.predicted_label AS tag,p.confidence AS value,p.model_version AS detail FROM predictions p JOIN devices d ON d.id=p.device_id WHERE d.name=:device ORDER BY p.ts_utc DESC,p.id DESC LIMIT :limit");
    $stmt->bindValue(':device', 'ESP32-01'); $stmt->bindValue(':limit', $limit, PDO::PARAM_INT); $stmt->execute();
    $items = array_merge($items, $stmt->fetchAll());
}
usort($items, static function ($a, $b) use ($sort): int {
    if ($sort === 'value_asc' || $sort === 'value_desc') {
        $result = (float) $a['value'] <=> (float) $b['value'];
        return $sort === 'value_asc' ? $result : -$result;
    }
    $result = strcmp($a['ts_utc'], $b['ts_utc']);
    return $sort === 'oldest' ? $result : -$result;
});
$items = array_slice($items, 0, $limit);
if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="motor-history.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ts_utc','kind','tag','value','quality_or_model']);
    foreach ($items as $item) { fputcsv($out, $item); }
    fclose($out);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($items, JSON_THROW_ON_ERROR);
