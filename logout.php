<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

// Invalidate the "remember me" token (if any).
clear_remember_me_token($conn);

// Clear all session data and destroy the session.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: login.php');
exit;
