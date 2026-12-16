<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

// Auth check MUST run before any output, otherwise the redirect fails.
require_login();

$successMessage = get_flash('success');
$errorMessage = get_flash('error');

// Fetch this user's existing registrations so buttons show the real state.
$registeredClasses = [];
$userId = current_user_id();
if ($userId === null) {
    $lookup = $conn->prepare('SELECT id FROM users WHERE username = ?');
    $lookup->bind_param('s', $_SESSION['username']);
    $lookup->execute();
    $found = $lookup->get_result()->fetch_assoc();
    $lookup->close();
    $userId = $found ? (int) $found['id'] : null;
    if ($userId !== null) {
        $_SESSION['user_id'] = $userId;
    }
}
if ($userId !== null) {
    $regStmt = $conn->prepare('SELECT class_name FROM class_registrations WHERE user_id = ?');
    $regStmt->bind_param('i', $userId);
    $regStmt->execute();
    $regResult = $regStmt->get_result();
    while ($regRow = $regResult->fetch_assoc()) {
        $registeredClasses[] = $regRow['class_name'];
    }
    $regStmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Classes - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3949ab;
            --secondary-color: #1e40af;
            --success-color: #16a34a;
            --warning-color: #ca8a04;
        }
        body {
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background: var(--gradient-glow);
            background-attachment: fixed;
            min-height: 100vh;
            line-height: 1.6;
            color: var(--ink);
        }
        .container {
            max-width: 1160px;
            margin: 2rem auto;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(12px);
            padding: 2.2rem;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(255, 255, 255, 0.85);
            animation: fade-up 0.45s var(--ease) both;
        }
        .header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 1.8rem; padding-bottom: 1.2rem;
            border-bottom: 2px solid var(--line);
            gap: 16px; flex-wrap: wrap;
        }
        .header h1 {
            font-size: 2.1rem; font-weight: 800; letter-spacing: -0.5px;
            color: var(--brand-700);
            display: flex; align-items: center; gap: 14px;
        }
        .header h1::before {
            content: '\f507';
            font-family: 'Font Awesome 6 Free'; font-weight: 900;
            font-size: 30px;
            background: var(--gradient-brand);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .back-to-dashboard-btn {
            display: inline-flex; align-items: center; gap: 0.6rem;
            padding: 0.8rem 1.6rem;
            background: var(--gradient-brand);
            color: white; text-decoration: none;
            border-radius: var(--radius-pill);
            font-weight: 700; font-size: 0.95rem;
            box-shadow: 0 8px 18px rgba(26, 35, 126, 0.3);
            transition: transform var(--t-fast), box-shadow var(--t-fast);
        }
        .back-to-dashboard-btn:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(26, 35, 126, 0.4); }
        .class-filters { display: flex; gap: 0.7rem; margin-bottom: 1.8rem; flex-wrap: wrap; }
        .filter-btn {
            padding: 0.55rem 1.25rem;
            border: 1.5px solid var(--line);
            border-radius: var(--radius-pill);
            background: #fff; cursor: pointer;
            font-size: 0.92rem; font-weight: 600; color: var(--ink-soft);
            transition: all var(--t-fast);
        }
        .filter-btn:hover { border-color: var(--brand-400); color: var(--brand-600); transform: translateY(-1px); }
        .filter-btn.active {
            background: var(--gradient-brand);
            color: #fff; border-color: transparent;
            box-shadow: 0 6px 14px rgba(26, 35, 126, 0.3);
        }
        .weekly-schedule { display: grid; gap: 1.4rem; margin-bottom: 2rem; }
        .class-card {
            position: relative;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 1.6rem 1.7rem;
            display: grid; grid-template-columns: 1fr 2fr 1fr; gap: 1.5rem;
            align-items: center;
            overflow: hidden;
            transition: transform var(--t), box-shadow var(--t), border-color var(--t);
            animation: fade-up 0.5s var(--ease) both;
        }
        .class-card:nth-child(2) { animation-delay: 0.1s; }
        .class-card:nth-child(3) { animation-delay: 0.2s; }
        .class-card::before {
            content: '';
            position: absolute; left: 0; top: 0; bottom: 0;
            width: 5px;
            background: var(--gradient-brand);
            opacity: 0.85;
        }
        .class-card[data-category="Computer Science"]::before { background: linear-gradient(180deg, #00acc1, #26c6da); }
        .class-card[data-category="Electronics"]::before { background: linear-gradient(180deg, #ef6c00, #ffa726); }
        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(92, 107, 192, 0.45);
        }
        .class-time {
            text-align: center;
            background: var(--surface-soft);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 0.8rem 0.5rem;
        }
        .class-date { font-size: 1.1rem; font-weight: 800; color: var(--primary-color); text-transform: uppercase; letter-spacing: 0.5px; }
        .class-hour { color: var(--ink-soft); font-size: 0.9rem; font-weight: 500; }
        .class-details h3 { font-size: 1.4rem; color: var(--ink); margin-bottom: 0.5rem; font-weight: 700; letter-spacing: -0.2px; }
        .class-info { display: flex; gap: 1.3rem; color: var(--ink-soft); font-size: 0.88rem; flex-wrap: wrap; }
        .class-info span { display: flex; align-items: center; gap: 0.5rem; }
        .class-info i { color: var(--brand-400); }
        .class-tags { display: flex; gap: 0.5rem; margin-top: 0.7rem; flex-wrap: wrap; }
        .tag {
            padding: 0.28rem 0.8rem;
            background: #eef1ff;
            border: 1px solid #dde3ff;
            border-radius: var(--radius-pill);
            font-size: 0.76rem; font-weight: 700;
            color: var(--brand-600);
            letter-spacing: 0.2px;
        }
        .class-action { text-align: right; }
        .register-btn {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.8rem 1.6rem;
            background: linear-gradient(135deg, #16a34a, #43c06a);
            color: white; border: none;
            border-radius: var(--radius-pill);
            cursor: pointer; font-weight: 700; font-size: 0.95rem;
            box-shadow: 0 8px 18px rgba(22, 163, 74, 0.32);
            transition: transform var(--t-fast), box-shadow var(--t-fast), filter var(--t-fast);
        }
        .register-btn:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(22, 163, 74, 0.42); filter: brightness(1.05); }
        .register-btn.registered {
            background: linear-gradient(135deg, #f9a825, #fbc02d);
            box-shadow: 0 8px 18px rgba(249, 168, 37, 0.3);
            cursor: default;
        }
        .register-btn:disabled { opacity: 0.7; cursor: wait; transform: none; }
        .seats-left {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 0.85rem; color: var(--ink-soft);
            margin-top: 0.7rem; font-weight: 600;
        }
        .seats-left::before {
            content: '\f0c0';
            font-family: 'Font Awesome 6 Free'; font-weight: 900;
            color: var(--brand-400); font-size: 0.8rem;
        }
        .card-message { display: none; color: var(--success-600); margin-top: 10px; font-weight: 600; font-size: 0.9rem; }
        .card-message.error { color: var(--danger-600); }
        @media (max-width: 768px) {
            .container { margin: 1rem; padding: 1.3rem; }
            .header h1 { font-size: 1.5rem; }
            .class-card { grid-template-columns: 1fr; text-align: center; }
            .class-action { text-align: center; }
            .class-info { justify-content: center; }
            .class-tags { justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Interactive Classes</h1>
            <a href="dashboard.php" class="back-to-dashboard-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if ($successMessage): ?><div class="flash flash-success"><?= e($successMessage) ?></div><?php endif; ?>
        <?php if ($errorMessage): ?><div class="flash flash-error"><?= e($errorMessage) ?></div><?php endif; ?>

        <div class="class-filters" role="group" aria-label="Filter classes">
            <button type="button" class="filter-btn active" data-filter="all">All Classes</button>
            <button type="button" class="filter-btn" data-filter="Mathematics">Mathematics</button>
            <button type="button" class="filter-btn" data-filter="Computer Science">Computer Science</button>
            <button type="button" class="filter-btn" data-filter="Electronics">Electronics</button>
        </div>

        <div class="weekly-schedule">
            <div class="class-card" data-category="Mathematics">
                <div class="class-time">
                    <div class="class-date">Monday</div>
                    <div class="class-hour">09:00 - 10:30 AM</div>
                </div>
                <div class="class-details">
                    <h3>Engineering Mathematics 3</h3>
                    <div class="class-info">
                        <span><i class="fas fa-user"></i> Prof. W.K Deemantha</span>
                        <span><i class="fas fa-users"></i> 30 Students Max</span>
                        <span><i class="fas fa-clock"></i> 90 Minutes</span>
                    </div>
                    <div class="class-tags">
                        <span class="tag">Mathematics</span>
                        <span class="tag">Advanced</span>
                        <span class="tag">Interactive</span>
                    </div>
                </div>
                <div class="class-action">
                    <?php if (in_array('Engineering Mathematics 3', $registeredClasses, true)): ?>
                        <button type="button" class="register-btn registered" disabled>
                            <i class="fas fa-check"></i> Registered
                        </button>
                    <?php else: ?>
                        <form class="register-form" action="register_class.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="class_name" value="Engineering Mathematics 3">
                            <button type="submit" class="register-btn">
                                <i class="fas fa-check-circle"></i> Register
                            </button>
                        </form>
                    <?php endif; ?>
                    <span class="seats-left">5 seats left</span>
                    <div class="card-message" role="status"></div>
                </div>
            </div>

            <div class="class-card" data-category="Computer Science">
                <div class="class-time">
                    <div class="class-date">Tuesday</div>
                    <div class="class-hour">11:00 - 12:30 PM</div>
                </div>
                <div class="class-details">
                    <h3>Introduction To Python</h3>
                    <div class="class-info">
                        <span><i class="fas fa-user"></i> Dr. M.K Perera</span>
                        <span><i class="fas fa-users"></i> 25 Students Max</span>
                        <span><i class="fas fa-clock"></i> 90 Minutes</span>
                    </div>
                    <div class="class-tags">
                        <span class="tag">Computer Science</span>
                        <span class="tag">Intermediate</span>
                        <span class="tag">Live Demo</span>
                    </div>
                </div>
                <div class="class-action">
                    <?php if (in_array('Introduction To Python', $registeredClasses, true)): ?>
                        <button type="button" class="register-btn registered" disabled>
                            <i class="fas fa-check"></i> Registered
                        </button>
                    <?php else: ?>
                        <form class="register-form" action="register_class.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="class_name" value="Introduction To Python">
                            <button type="submit" class="register-btn">
                                <i class="fas fa-check-circle"></i> Register
                            </button>
                        </form>
                    <?php endif; ?>
                    <span class="seats-left">8 seats left</span>
                    <div class="card-message" role="status"></div>
                </div>
            </div>

            <div class="class-card" data-category="Electronics">
                <div class="class-time">
                    <div class="class-date">Wednesday</div>
                    <div class="class-hour">02:00 - 03:30 PM</div>
                </div>
                <div class="class-details">
                    <h3>Electronics 2</h3>
                    <div class="class-info">
                        <span><i class="fas fa-user"></i> Prof. D. Wijesuuriya</span>
                        <span><i class="fas fa-users"></i> 20 Students Max</span>
                        <span><i class="fas fa-clock"></i> 90 Minutes</span>
                    </div>
                    <div class="class-tags">
                        <span class="tag">Electronics</span>
                        <span class="tag">Advanced</span>
                        <span class="tag">Lab Work</span>
                    </div>
                </div>
                <div class="class-action">
                    <?php if (in_array('Electronics 2', $registeredClasses, true)): ?>
                        <button type="button" class="register-btn registered" disabled>
                            <i class="fas fa-check"></i> Registered
                        </button>
                    <?php else: ?>
                        <form class="register-form" action="register_class.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="class_name" value="Electronics 2">
                            <button type="submit" class="register-btn">
                                <i class="fas fa-check-circle"></i> Register
                            </button>
                        </form>
                    <?php endif; ?>
                    <span class="seats-left">5 seats left</span>
                    <div class="card-message" role="status"></div>
                </div>
            </div>
        </div>
    </div>
    <script>
        // Category filters.
        document.querySelectorAll('.filter-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.filter-btn').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                var filter = btn.getAttribute('data-filter');
                document.querySelectorAll('.class-card').forEach(function (card) {
                    card.style.display = (filter === 'all' || card.getAttribute('data-category') === filter) ? '' : 'none';
                });
            });
        });

        // Real registration via AJAX — success is only shown after the server confirms.
        document.querySelectorAll('.register-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var card = form.closest('.class-card');
                var button = form.querySelector('.register-btn');
                var message = card.querySelector('.card-message');
                button.disabled = true;
                button.textContent = 'Registering...';
                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    message.textContent = data.message || 'Done.';
                    message.classList.toggle('error', !data.success);
                    message.style.display = 'block';
                    if (data.success) {
                        button.classList.add('registered');
                        button.innerHTML = '<i class="fas fa-check"></i> Registered';
                        button.disabled = true;
                    } else {
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-check-circle"></i> Register';
                    }
                })
                .catch(function () {
                    message.textContent = 'Network error. Please try again.';
                    message.classList.add('error');
                    message.style.display = 'block';
                    button.disabled = false;
                    button.innerHTML = '<i class="fas fa-check-circle"></i> Register';
                });
            });
        });
    </script>
</body>
</html>
