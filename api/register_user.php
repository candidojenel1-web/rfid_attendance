<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_admin_api();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = json_decode(file_get_contents('php://input'), true);
if (!is_array($raw)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid JSON payload.']);
    exit;
}

$uid     = trim($raw['rfid_uid'] ?? '');
$code    = trim($raw['student_or_emp_no'] ?? '');
$name    = trim($raw['full_name'] ?? '');
$dept    = trim($raw['department'] ?? '');
$shiftId = (int)($raw['shift_id'] ?? 1);

$useCustom = !empty($raw['use_custom']);
$cStartRaw = $useCustom ? trim((string)($raw['custom_start_time'] ?? '')) : '';
$cEndRaw   = $useCustom ? trim((string)($raw['custom_end_time'] ?? '')) : '';
$validTime = static fn(string $t): bool => (bool)preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $t);

$cStart = ($useCustom && $cStartRaw !== '') ? $cStartRaw : null;
$cEnd   = ($useCustom && $cEndRaw !== '') ? $cEndRaw : null;
$cGrace = ($useCustom && isset($raw['custom_grace_minutes']) && $raw['custom_grace_minutes'] !== '')
    ? max(0, (int)$raw['custom_grace_minutes'])
    : null;

if ($uid === '' || $code === '' || $name === '' || $dept === '' || $shiftId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Kumpletuhin lahat ng fields kasama ang schedule.']);
    exit;
}

if ($useCustom && (!$cStart || !$cEnd || !$validTime($cStart) || !$validTime($cEnd))) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ilagay ang valid na Custom Start at End Time.']);
    exit;
}

$shiftCheck = $mysqli->prepare("SELECT id FROM shifts WHERE id = ? LIMIT 1");
if ($shiftCheck) {
    $shiftCheck->bind_param('i', $shiftId);
    $shiftCheck->execute();
    if (!$shiftCheck->get_result()->fetch_assoc()) {
        $shiftCheck->close();
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid ang napiling shift.']);
        exit;
    }
    $shiftCheck->close();
}

$stmt = $mysqli->prepare(
    "INSERT INTO users
       (rfid_uid, student_or_emp_no, full_name, department, shift_id, custom_start_time, custom_end_time, custom_grace_minutes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);
if (!$stmt) {
    error_log('register_user prepare failed: ' . $mysqli->error);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('ssssissi', $uid, $code, $name, $dept, $shiftId, $cStart, $cEnd, $cGrace);

if ($stmt->execute()) {
    $stmt->close();
    echo json_encode(['ok' => true, 'message' => "Na-register na si {$name} ({$uid})."]);
} else {
    $errno = $stmt->errno ?: $mysqli->errno;
    error_log('register_user execute failed: ' . $stmt->error);
    $stmt->close();
    if ($errno === 1062) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Duplicate na ang RFID UID o Student/Employee No.']);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Hindi ma-save ang user.']);
    }
}
