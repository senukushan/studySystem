<?php
/**
 * Class registration endpoint.
 *
 * Accepts POST with csrf_token + class_name. Responds with JSON when the
 * request looks like AJAX (fetch), otherwise redirects back to
 * interactive_classes.php with a flash message.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

require_login();

$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
    || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

function respond(bool $ok, string $message, bool $isAjax, int $status = 200): void
{
    if ($isAjax) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['success' => $ok, 'message' => $message]);
        exit;
    }
    flash($ok ? 'success' : 'error', $message);
    header('Location: interactive_classes.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respond(false, 'Invalid request.', $isAjax, 405);
}

if (!verify_csrf()) {
    respond(false, 'Security check failed. Please try again.', $isAjax, 419);
}

$className = trim((string) ($_POST['class_name'] ?? ''));
if (!is_valid_class_name($className)) {
    respond(false, 'Unknown class.', $isAjax, 422);
}

$userId = current_user_id();
if ($userId === null) {
    // Fallback for sessions created before user_id was stored.
    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->bind_param('s', $_SESSION['username']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $userId = $row ? (int) $row['id'] : null;
    if ($userId !== null) {
        $_SESSION['user_id'] = $userId;
    }
}
if ($userId === null) {
    respond(false, 'Account not found. Please log in again.', $isAjax, 401);
}

$stmt = $conn->prepare(
    'INSERT INTO class_registrations (user_id, class_name) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE created_at = created_at'
);
$stmt->bind_param('is', $userId, $className);
$executed = $stmt->execute();
// affected_rows: 1 = new registration inserted; 0 = duplicate (no change).
$alreadyRegistered = $executed && $stmt->affected_rows !== 1;
$stmt->close();

if (!$executed) {
    error_log('Class registration failed for user ' . $userId);
    respond(false, 'Registration failed. Please try again.', $isAjax, 500);
}

if ($alreadyRegistered) {
    respond(true, 'You are already registered for ' . $className . '.', $isAjax);
}

respond(true, 'You successfully registered for ' . $className . '.', $isAjax);
