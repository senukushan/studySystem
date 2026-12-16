<?php
/**
 * Shared session, CSRF, flash-message and authentication helpers.
 *
 * Include this file at the very top of every page that needs a session,
 * BEFORE any output, so that redirects (header Location) always work.
 *
 * Usage:
 *   require_once __DIR__ . '/auth.php';
 *   require_login(); // redirects to login.php when not authenticated
 */

// Start the session with hardened cookie settings.
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $isSecure,
        'use_strict_mode' => true,
    ]);
}

// Basic security headers (safe to send on every response).
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/** Escape a string for safe HTML output. Always use this for user data. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Return the current CSRF token, generating one if needed. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden form field carrying the CSRF token. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Verify the CSRF token submitted with a POST request. */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && $submitted !== '' && hash_equals($expected, $submitted);
}

/** Store a flash message to display on the next page load. */
function flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

/** Retrieve (and clear) a flash message. */
function get_flash(string $key): ?string
{
    if (!empty($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}

/** Retrieve (and clear) previously submitted form values (sticky inputs). */
function get_old(string $key): string
{
    if (!empty($_SESSION['old'][$key])) {
        $value = (string) $_SESSION['old'][$key];
        unset($_SESSION['old'][$key]);
        return $value;
    }
    return '';
}

/** Store form values so they can be re-displayed after a failed submit. */
function set_old(array $values): void
{
    $_SESSION['old'] = $values;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['username']);
}

function current_username(): ?string
{
    return $_SESSION['username'] ?? null;
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * Require an authenticated user. Redirects to login.php otherwise.
 * Must be called before any output.
 */
function require_login(): void
{
    // Idle timeout: 30 minutes.
    if (is_logged_in() && isset($_SESSION['last_activity'])) {
        if (time() - (int) $_SESSION['last_activity'] > 1800) {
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
        }
    }
    if (!is_logged_in()) {
        // Try "remember me" persistent login before forcing a login.
        if (try_remember_me_login()) {
            return;
        }
        header('Location: login.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Attempt to log the user in via the "remember me" cookie.
 * Returns true on success. Requires db.php to have been included.
 */
function try_remember_me_login(): bool
{
    if (empty($_COOKIE['remember_me'])) {
        return false;
    }
    if (!isset($GLOBALS['conn']) || !($GLOBALS['conn'] instanceof mysqli)) {
        return false;
    }
    $parts = explode(':', (string) $_COOKIE['remember_me'], 2);
    if (count($parts) !== 2) {
        return false;
    }
    [$selector, $validator] = $parts;
    if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
        return false;
    }
    $conn = $GLOBALS['conn'];
    $stmt = $conn->prepare(
        'SELECT pl.id, pl.user_id, pl.validator_hash, pl.expires_at, u.username
         FROM persistent_logins pl
         JOIN users u ON u.id = pl.user_id
         WHERE pl.selector = ?'
    );
    $stmt->bind_param('s', $selector);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$row || strtotime($row['expires_at']) < time()
        || !hash_equals($row['validator_hash'], hash('sha256', $validator))) {
        // Invalid/expired token: clear cookie and any stored row.
        if ($row) {
            $del = $conn->prepare('DELETE FROM persistent_logins WHERE id = ?');
            $del->bind_param('i', $row['id']);
            $del->execute();
            $del->close();
        }
        setcookie('remember_me', '', time() - 42000, '/', '', false, true);
        return false;
    }

    // Rotate the validator on every use.
    $newValidator = bin2hex(random_bytes(32));
    $newHash = hash('sha256', $newValidator);
    $upd = $conn->prepare('UPDATE persistent_logins SET validator_hash = ? WHERE id = ?');
    $upd->bind_param('si', $newHash, $row['id']);
    $upd->execute();
    $upd->close();
    setcookie('remember_me', $selector . ':' . $newValidator, time() + 30 * 24 * 3600, '/', '', false, true);

    session_regenerate_id(true);
    $_SESSION['username'] = $row['username'];
    $_SESSION['user_id'] = (int) $row['user_id'];
    $_SESSION['last_activity'] = time();
    return true;
}

/** Create a "remember me" token for the given user and set the cookie. */
function create_remember_me_token(mysqli $conn, int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $validatorHash = hash('sha256', $validator);
    $expiresAt = date('Y-m-d H:i:s', time() + 30 * 24 * 3600);
    $stmt = $conn->prepare(
        'INSERT INTO persistent_logins (user_id, selector, validator_hash, expires_at)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->bind_param('isss', $userId, $selector, $validatorHash, $expiresAt);
    $stmt->execute();
    $stmt->close();
    setcookie('remember_me', $selector . ':' . $validator, time() + 30 * 24 * 3600, '/', '', false, true);
}

/** Delete the "remember me" token (if any) and clear the cookie. */
function clear_remember_me_token(mysqli $conn): void
{
    if (!empty($_COOKIE['remember_me'])) {
        $parts = explode(':', (string) $_COOKIE['remember_me'], 2);
        if (count($parts) === 2) {
            $stmt = $conn->prepare('DELETE FROM persistent_logins WHERE selector = ?');
            $stmt->bind_param('s', $parts[0]);
            $stmt->execute();
            $stmt->close();
        }
    }
    setcookie('remember_me', '', time() - 42000, '/', '', false, true);
}
