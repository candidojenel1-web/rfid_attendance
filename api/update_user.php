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

$id      = (int)($raw['id'] ?? 0);
$uid     = trim($raw['rfid_uid'] ?? '');
$code    = trim($raw['student_or_emp_no'] ?? '');
$name    = trim($raw['full_name'] ?? '');
$dept    = trim($raw['department'] ?? '');
$shiftId = (int)($raw['shift_id'] ?? 0);
$status  = (($raw['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';

$useCustom = !empty($raw['use_custom']);
$cStart = ($useCustom && !empty($raw['custom_start_time'])) ? $raw['custom_start_time'] : null;
$cEnd   = ($useCustom && !empty($raw['custom_end_time'])) ? $raw['custom_end_time'] : null;
$cGrace = ($useCustom && isset($raw['custom_grace_minutes']) && $raw['custom_grace_minutes'] !== '')
    ? max(0, (int)$raw['custom_grace_minutes'])
    : null;

if ($id <= 0 || $uid === '' || $code === '' || $name === '' || $dept === '' || $shiftId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Kumpletuhin lahat ng required fields.']);
    exit;
}

if ($useCustom && (!$cStart || !$cEnd)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ilagay ang Custom Start at End Time.']);
    exit;
}

$stmt = $mysqli->prepare(
    "UPDATE users
     SET rfid_uid = ?, student_or_emp_no = ?, full_name = ?, department = ?,
         shift_id = ?, custom_start_time = ?, custom_end_time = ?, custom_grace_minutes = ?, status = ?
     WHERE id = ?"
);
$stmt->bind_param(
    'ssssissisi',
    $uid, $code, $name, $dept, $shiftId, $cStart, $cEnd, $cGrace, $status, $id
);

if ($stmt->execute()) {
    echo json_encode(['ok' => true, 'message' => "Na-update na si {$name}."]);
} else {
    if ($mysqli->errno === 1062) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Duplicate na ang RFID UID o ID Number.']);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Hindi ma-update ang user.']);
    }
}
