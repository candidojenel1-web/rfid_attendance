<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'type' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

$raw = json_decode(file_get_contents('php://input'), true);
$uid = trim($raw['rfid_uid'] ?? '');

if ($uid === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'type' => 'error', 'message' => 'Walang nabasang RFID UID.']);
    exit;
}

$stmt = $mysqli->prepare("
    SELECT u.id, u.full_name, u.department, u.status,
           u.custom_start_time, u.custom_end_time, u.custom_grace_minutes,
           COALESCE(s.name, 'Default') AS shift_name,
           COALESCE(s.start_time, '08:00:00') AS start_time,
           COALESCE(s.end_time, '17:00:00') AS end_time,
           COALESCE(s.grace_minutes, 15) AS grace_minutes
    FROM users u
    LEFT JOIN shifts s ON s.id = u.shift_id
    WHERE u.rfid_uid = ?
    LIMIT 1
");
$stmt->bind_param('s', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || $user['status'] !== 'active') {
    http_response_code(404);
    echo json_encode(['ok' => false, 'type' => 'error', 'message' => "Unregistered o inactive card: {$uid}"]);
    exit;
}

$userId   = (int)$user['id'];
$nowTime  = date('H:i:s');
$today    = date('Y-m-d');
$logDate  = $today;

$hasCustom  = !empty($user['custom_start_time']) && !empty($user['custom_end_time']);
$startTime  = $hasCustom ? $user['custom_start_time'] : $user['start_time'];
$endTime    = $hasCustom ? $user['custom_end_time']   : $user['end_time'];
$graceMin   = $hasCustom ? (int)($user['custom_grace_minutes'] ?? 0) : (int)$user['grace_minutes'];
$shiftLabel = $hasCustom ? 'Custom Schedule' : $user['shift_name'];

$isOvernight = ($endTime < $startTime);
if ($isOvernight && $nowTime <= $endTime) {
    $logDate = date('Y-m-d', strtotime('-1 day'));
}

$shiftStartTs = strtotime("{$logDate} {$startTime}");
$cutoffTs     = $shiftStartTs + ($graceMin * 60);
$nowTs        = time();

$stmt = $mysqli->prepare("SELECT id, time_in, time_out, updated_at FROM attendance_logs WHERE user_id = ? AND log_date = ? LIMIT 1");
$stmt->bind_param('is', $userId, $logDate);
$stmt->execute();
$log = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$log) {
    $lateStatus = ($nowTs > $cutoffTs) ? 'late' : 'on_time';
    $stmt = $mysqli->prepare("INSERT INTO attendance_logs (user_id, log_date, time_in, late_status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('isss', $userId, $logDate, $nowTime, $lateStatus);
    $stmt->execute();
    $stmt->close();

    echo json_encode([
        'ok' => true,
        'type' => 'time_in',
        'message' => "Time In ({$shiftLabel}) — {$nowTime} [" . strtoupper($lateStatus) . "]",
        'user' => $user,
        'late_status' => $lateStatus
    ]);
    exit;
}

$lastUpdate = !empty($log['updated_at']) ? strtotime($log['updated_at']) : 0;
if ($lastUpdate > 0 && ($nowTs - $lastUpdate) < 60) {
    $remaining = 60 - ($nowTs - $lastUpdate);
    http_response_code(429);
    echo json_encode([
        'ok' => false,
        'type' => 'cooldown',
        'message' => "Kaka-scan lang ni {$user['full_name']}. Maghintay ng {$remaining}s.",
        'user' => $user
    ]);
    exit;
}

$logId = (int)$log['id'];
$stmt = $mysqli->prepare("UPDATE attendance_logs SET time_out = ?, updated_at = NOW() WHERE id = ?");
$stmt->bind_param('si', $nowTime, $logId);
$stmt->execute();
$stmt->close();

echo json_encode([
    'ok' => true,
    'type' => 'time_out',
    'message' => "Time Out ({$shiftLabel}) — {$nowTime}",
    'user' => $user
]);
