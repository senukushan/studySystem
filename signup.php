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
        header('Location: signup.php');
        exit;
    }

    $fullname = trim((string) ($_POST['fullname'] ?? ''));
    $registrationNumber = trim((string) ($_POST['registration_number'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? ''); // never trim passwords

    $old = [
        'fullname' => $fullname,
        'registration_number' => $registrationNumber,
        'email' => $email,
        'username' => $username,
    ];

    $errors = validate_signup([
        'fullname' => $fullname,
        'registration_number' => $registrationNumber,
        'email' => $email,
        'username' => $username,
        'password' => $password,
    ]);
    if ($errors) {
        flash('error', implode(' ', $errors));
        set_old($old);
        header('Location: signup.php');
        exit;
    }

    // Check for duplicate username/email without leaking which one.
    $check = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
    $check->bind_param('ss', $username, $email);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();
    $check->close();
    if ($exists) {
        flash('error', 'That username or email is already in use. Please choose different details.');
        set_old($old);
        header('Location: signup.php');
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare(
        'INSERT INTO users (fullname, registration_number, email, username, password)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('sssss', $fullname, $registrationNumber, $email, $username, $passwordHash);
    $executed = $stmt->execute();
    $errno = $stmt->errno;
    $stmt->close();

    if ($executed) {
        flash('success', 'Account created successfully. Please log in.');
        header('Location: login.php');
        exit;
    }

    // 1062 = duplicate key (race condition between check and insert).
    if ($errno === 1062) {
        flash('error', 'That username or email is already in use. Please choose different details.');
    } else {
        error_log('Signup insert failed (errno ' . $errno . ')');
        flash('error', 'Signup failed. Please try again.');
    }
    set_old($old);
    header('Location: signup.php');
    exit;
}

$error = get_flash('error');
$success = get_flash('success');
$oldFullname = get_old('fullname');
$oldRegistration = get_old('registration_number');
$oldEmail = get_old('email');
$oldUsername = get_old('username');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card wide">
        <div class="auth-header">
            <div class="auth-logo"><i class="fa-solid fa-user-plus"></i></div>
            <h2>Create Account</h2>
            <p>Join our virtual study community</p>
        </div>

        <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="flash flash-success"><?= e($success) ?></div><?php endif; ?>

        <form action="signup.php" method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <div class="auth-field">
                <label for="fullname">Full Name</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" value="<?= e($oldFullname) ?>" required autocomplete="name">
                </div>
            </div>
            <div class="auth-field">
                <label for="registration">Registration Number</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-id-card"></i>
                    <input type="text" id="registration" name="registration_number" placeholder="Enter registration number" value="<?= e($oldRegistration) ?>" required autocomplete="off">
                </div>
            </div>
            <div class="auth-field">
                <label for="email">Email Address</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="Enter your email" value="<?= e($oldEmail) ?>" required autocomplete="email">
                </div>
            </div>
            <div class="auth-field">
                <label for="username">Username</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-at"></i>
                    <input type="text" id="username" name="username" placeholder="Choose a username" value="<?= e($oldUsername) ?>" required autocomplete="username">
                </div>
            </div>
            <div class="auth-field">
                <label for="password">Password</label>
                <div class="input-with-icon">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="At least 8 characters" required autocomplete="new-password" minlength="8">
                </div>
            </div>
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php" class="auth-link">Sign in</a>
        </div>
        <p class="auth-terms">By signing up, you agree to use this platform for study purposes.</p>
    </div>
</body>
</html>
