<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_admin_logged_in(): bool {
    return isset($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] > 0;
}

function require_admin_page(): void {
    if (!is_admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin_api(): void {
    if (!is_admin_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Unauthorized. Mag-login muna bilang admin.']);
        exit;
    }
}
