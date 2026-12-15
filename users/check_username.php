<?php
/**
 * users/check_username.php — JSON availability check for the User form (Admin only)
 */
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$meStmt = db()->prepare('SELECT role, is_active FROM users WHERE user_id = ?');
$meStmt->execute([(int)$_SESSION['user']['user_id']]);
$me = $meStmt->fetch();

if (!$me || !$me['is_active'] || $me['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$username  = trim($_GET['username'] ?? '');
$excludeId = isset($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : 0;

if ($username === '') {
    echo json_encode([
        'valid'     => false,
        'available' => false,
        'message'   => '',
    ]);
    exit;
}

if (mb_strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
    echo json_encode([
        'valid'     => false,
        'available' => false,
        'message'   => 'Only letters, numbers, dots, underscores, and hyphens are allowed (max 50 chars).',
    ]);
    exit;
}

if ($excludeId > 0) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND user_id <> ?');
    $stmt->execute([$username, $excludeId]);
} else {
    $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $stmt->execute([$username]);
}

$taken = (int)$stmt->fetchColumn() > 0;

echo json_encode([
    'valid'     => true,
    'available' => !$taken,
    'message'   => $taken
        ? 'Username "' . $username . '" is already taken.'
        : 'Username "' . $username . '" is available.',
]);
