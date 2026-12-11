<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_api_login();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST required']); exit; }
verify_csrf();
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) { http_response_code(400); echo json_encode(['error' => 'Invalid JSON body']); exit; }
$alarmId = filter_var($payload['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$alarmId) { http_response_code(400); echo json_encode(['error' => 'Invalid alarm id']); exit; }
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE alarms SET acknowledged_by=:user,acknowledged_at=UTC_TIMESTAMP(3) WHERE id=:id AND acknowledged_at IS NULL');
    $stmt->execute(['user' => (int) $_SESSION['user_id'], 'id' => $alarmId]);
    if ($stmt->rowCount() !== 1) { $pdo->rollBack(); http_response_code(404); echo json_encode(['error' => 'Alarm not found or already acknowledged']); exit; }
    audit($pdo, (int) $_SESSION['user_id'], 'alarm_acknowledged', 'Acknowledged alarm id ' . $alarmId);
    $pdo->commit();
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    throw $e;
}
