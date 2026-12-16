<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Security check failed. Please try again.');
        header('Location: forgot_password.php');
        exit;
    }

    $email = trim((string) ($_POST['email'] ?? ''));
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);
            // Invalidate any previous tokens for this user.
            $del = $conn->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $del->bind_param('i', $row['id']);
            $del->execute();
            $del->close();

            $ins = $conn->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
            );
            $ins->bind_param('iss', $row['id'], $tokenHash, $expiresAt);
            $ins->execute();
            $ins->close();

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $resetUrl = $scheme . '://' . $host . '/reset_password.php?token=' . $rawToken;
            $subject = 'Reset your password — Virtual Study Groups Platform';
            $body = "Hello,\n\nUse this link to reset your password (valid for 1 hour):\n$resetUrl\n\nIf you did not request this, ignore this email.";
            // If mail is not configured, the link is logged server-side (see README).
            if (!@mail($email, $subject, $body)) {
                error_log('Password reset link for user ' . $row['id'] . ': ' . $resetUrl);
            }
        }
    }

    // Always show the same message to avoid revealing whether an email exists.
    flash('success', 'If an account exists for that email, a password reset link has been sent.');
    header('Location: forgot_password.php');
    exit;
}

$error = get_flash('error');
$success = get_flash('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo"><i class="fa-solid fa-key"></i></div>
            <h2>Forgot Password</h2>
            <p>Enter your email and we will send you a reset link.</p>
        </div>
        <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="flash flash-success"><?= e($success) ?></div><?php endif; ?>
        <form method="POST" action="forgot_password.php">
            <?= csrf_field() ?>
            <div class="auth-field">
                <label for="email">Email Address</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required autocomplete="email" autofocus>
                </div>
            </div>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Send Reset Link</button>
        </form>
        <div class="auth-footer">
            <a href="login.php" class="auth-link">Back to login</a>
        </div>
    </div>
</body>
</html>
