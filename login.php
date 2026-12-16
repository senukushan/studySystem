<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Security check failed. Please try again.');
        header('Location: login.php');
        exit;
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? ''); // never trim passwords
    $remember = isset($_POST['remember']);

    $errors = validate_login(['username' => $username, 'password' => $password]);
    if ($errors) {
        flash('error', implode(' ', $errors));
        set_old(['username' => $username]);
        header('Location: login.php');
        exit;
    }

    // Rate limiting: max 5 failed attempts per IP in the last 15 minutes.
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $recent = 0;
    $countStmt = $conn->prepare(
        'SELECT COUNT(*) AS c FROM login_attempts
         WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    if ($countStmt) {
        $countStmt->bind_param('s', $ip);
        $countStmt->execute();
        $countRow = $countStmt->get_result()->fetch_assoc();
        $recent = (int) ($countRow['c'] ?? 0);
        $countStmt->close();
    }
    if ($recent >= 5) {
        flash('error', 'Too many failed login attempts. Please try again in 15 minutes.');
        set_old(['username' => $username]);
        header('Location: login.php');
        exit;
    }

    $stmt = $conn->prepare('SELECT id, password FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && password_verify($password, $row['password'])) {
        // Prevent session fixation: new session ID on privilege change.
        session_regenerate_id(true);
        $_SESSION['username'] = $username;
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['old']);
        if ($remember) {
            create_remember_me_token($conn, (int) $row['id']);
        }
        header('Location: dashboard.php');
        exit;
    }

    // Generic failure message (no user enumeration).
    $attempt = $conn->prepare('INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)');
    if ($attempt) {
        // Column is VARCHAR(30): truncate so long garbage input cannot break the insert.
        $attemptUsername = mb_substr($username, 0, 30);
        $attempt->bind_param('ss', $ip, $attemptUsername);
        $attempt->execute();
        $attempt->close();
    }
    flash('error', 'Invalid username or password.');
    set_old(['username' => $username]);
    header('Location: login.php');
    exit;
}

$error = get_flash('error');
$success = get_flash('success');
$oldUsername = get_old('username');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo"><i class="fa-solid fa-graduation-cap"></i></div>
            <h2>Welcome Back</h2>
            <p>Please login to access your account</p>
        </div>

        <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="flash flash-success"><?= e($success) ?></div><?php endif; ?>

        <form action="login.php" method="POST" autocomplete="on">
            <?= csrf_field() ?>
            <div class="auth-field">
                <label for="username">Username</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="username" name="username" placeholder="Enter your username" value="<?= e($oldUsername) ?>" required autofocus autocomplete="username">
                </div>
            </div>
            <div class="auth-field">
                <label for="password">Password</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>
            </div>
            <div class="auth-row">
                <label class="remember">
                    <input type="checkbox" name="remember" value="1">
                    <span>Remember me</span>
                </label>
                <a href="forgot_password.php" class="auth-link">Forgot password?</a>
            </div>
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign in
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="signup.php" class="auth-link">Create one</a>
        </div>
    </div>
</body>
</html>
