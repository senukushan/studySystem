<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenHash = hash('sha256', $token);
$resetRow = null;

if ($token !== '') {
    $stmt = $conn->prepare(
        'SELECT id, user_id, expires_at, used_at FROM password_resets WHERE token_hash = ?'
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $resetRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$tokenValid = $resetRow && $resetRow['used_at'] === null && strtotime($resetRow['expires_at']) > time();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Security check failed. Please try again.');
        header('Location: reset_password.php?token=' . urlencode($token));
        exit;
    }
    if (!$tokenValid) {
        flash('error', 'This reset link is invalid or has expired. Please request a new one.');
        header('Location: forgot_password.php');
        exit;
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $errors = validate_password($password);
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if ($errors) {
        flash('error', implode(' ', $errors));
        header('Location: reset_password.php?token=' . urlencode($token));
        exit;
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $upd = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
    $upd->bind_param('si', $hash, $resetRow['user_id']);
    $upd->execute();
    $upd->close();

    $mark = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
    $mark->bind_param('i', $resetRow['id']);
    $mark->execute();
    $mark->close();

    // Invalidate "remember me" sessions after a password change.
    $clear = $conn->prepare('DELETE FROM persistent_logins WHERE user_id = ?');
    $clear->bind_param('i', $resetRow['user_id']);
    $clear->execute();
    $clear->close();

    flash('success', 'Password updated. Please log in with your new password.');
    header('Location: login.php');
    exit;
}

$error = get_flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo"><i class="fa-solid fa-shield-halved"></i></div>
            <h2>Reset Password</h2>
            <p>Choose a new password for your account.</p>
        </div>
        <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <?php if (!$tokenValid): ?>
            <div class="flash flash-error">This reset link is invalid or has expired.</div>
            <div class="auth-footer" style="border-top:none; padding-top:4px;">
                <a href="forgot_password.php" class="auth-link">Request a new reset link</a>
            </div>
        <?php else: ?>
            <form method="POST" action="reset_password.php">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="auth-field">
                    <label for="password">New Password</label>
                    <div class="input-with-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="At least 8 characters" required autocomplete="new-password" autofocus>
                    </div>
                </div>
                <div class="auth-field">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="input-with-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat your new password" required autocomplete="new-password">
                    </div>
                </div>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-check"></i> Update Password</button>
            </form>
        <?php endif; ?>
        <div class="auth-footer">
            <a href="login.php" class="auth-link">Back to login</a>
        </div>
    </div>
</body>
</html>
