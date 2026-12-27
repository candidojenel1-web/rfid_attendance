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

$id = (int)($raw['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid user ID.']);
    exit;
}

$check =$mysqli->prepare("SELECT full_name, rfid_uid FROM users WHERE id = ? LIMIT 1");
if (!$check) {
    error_log('delete_user prepare check failed: ' . $mysqli->error);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database error.']);
    exit;
}
$check->bind_param('i',$id);
$check->execute();$user = $check->get_result()->fetch_assoc();$check->close();

if (!$user) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Hindi nahanap ang user.']);
    exit;
}

// Dahil may ON DELETE CASCADE sa attendance_logs, mabubura rin ang logs ng user na ito
$stmt =$mysqli->prepare("DELETE FROM users WHERE id = ?");
if (!$stmt) {
    error_log('delete_user prepare delete failed: ' . $mysqli->error);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('i',$id);

if ($stmt->execute()) {$stmt->close();
    echo json_encode([
        'ok' => true,
        'message' => "Nabura na si {$user['full_name']} ({$user['rfid_uid']})."
    ]);
} else {
    error_log('delete_user execute failed: ' . $stmt->error);$stmt->close();
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Hindi mabura ang user.']);
}
