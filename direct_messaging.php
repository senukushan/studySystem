<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

require_login();

$meUsername = current_username();
$meId = current_user_id();
if ($meId === null) {
    $lookup = $conn->prepare('SELECT id FROM users WHERE username = ?');
    $lookup->bind_param('s', $meUsername);
    $lookup->execute();
    $found = $lookup->get_result()->fetch_assoc();
    $lookup->close();
    $meId = $found ? (int) $found['id'] : null;
    if ($meId !== null) {
        $_SESSION['user_id'] = $meId;
    }
}

// Send a message (POST).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Security check failed. Please try again.');
        header('Location: direct_messaging.php');
        exit;
    }
    $recipientUsername = trim((string) ($_POST['recipient'] ?? ''));
    $body = trim((string) ($_POST['body'] ?? ''));
    $errors = validate_message(['body' => $body]);
    if ($errors || $recipientUsername === '' || $recipientUsername === $meUsername) {
        flash('error', implode(' ', $errors) ?: 'Please choose a valid recipient.');
        header('Location: direct_messaging.php');
        exit;
    }
    $recStmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
    $recStmt->bind_param('s', $recipientUsername);
    $recStmt->execute();
    $recipient = $recStmt->get_result()->fetch_assoc();
    $recStmt->close();
    if (!$recipient) {
        flash('error', 'Recipient not found.');
        header('Location: direct_messaging.php');
        exit;
    }
    $ins = $conn->prepare('INSERT INTO messages (sender_id, recipient_id, body) VALUES (?, ?, ?)');
    $ins->bind_param('iis', $meId, $recipient['id'], $body);
    $ins->execute();
    $ins->close();
    header('Location: direct_messaging.php?with=' . urlencode($recipientUsername));
    exit;
}

// Contacts: every other registered user.
$contacts = [];
$contactStmt = $conn->prepare(
    'SELECT id, username, fullname FROM users WHERE id <> ? ORDER BY fullname ASC'
);
$contactStmt->bind_param('i', $meId);
$contactStmt->execute();
$contactResult = $contactStmt->get_result();
while ($c = $contactResult->fetch_assoc()) {
    $contacts[] = $c;
}
$contactStmt->close();

// Selected conversation.
$withUsername = trim((string) ($_GET['with'] ?? ''));
$withUser = null;
foreach ($contacts as $c) {
    if ($c['username'] === $withUsername) {
        $withUser = $c;
        break;
    }
}

$messages = [];
if ($withUser) {
    $msgStmt = $conn->prepare(
        'SELECT m.body, m.created_at, m.sender_id, u.username AS sender_username
         FROM messages m
         JOIN users u ON u.id = m.sender_id
         WHERE (m.sender_id = ? AND m.recipient_id = ?)
            OR (m.sender_id = ? AND m.recipient_id = ?)
         ORDER BY m.created_at ASC, m.id ASC'
    );
    $msgStmt->bind_param('iiii', $meId, $withUser['id'], $withUser['id'], $meId);
    $msgStmt->execute();
    $msgResult = $msgStmt->get_result();
    while ($m = $msgResult->fetch_assoc()) {
        $messages[] = $m;
    }
    $msgStmt->close();

    // Mark incoming messages as read.
    $mark = $conn->prepare(
        'UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND recipient_id = ? AND read_at IS NULL'
    );
    $mark->bind_param('ii', $withUser['id'], $meId);
    $mark->execute();
    $mark->close();
}

// AJAX polling endpoint: ?ajax=1&with=<username> returns JSON messages.
if (isset($_GET['ajax']) && $withUser) {
    header('Content-Type: application/json');
    $payload = [];
    foreach ($messages as $m) {
        $payload[] = [
            'body' => $m['body'],
            'created_at' => $m['created_at'],
            'mine' => ((int) $m['sender_id'] === $meId),
        ];
    }
    echo json_encode(['messages' => $payload]);
    exit;
}

$errorMessage = get_flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direct Messaging - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3949ab;
            --secondary-color: #29b6f6;
            --background-color: #f4f6fc;
            --border-color: #e4e7f2;
            --message-sent: linear-gradient(135deg, #3949ab, #5c6bc0);
            --message-received: #ffffff;
        }
        body {
            font-family: 'Segoe UI', -apple-system, sans-serif;
            background: var(--background-color);
            height: 100vh;
            overflow: hidden;
        }
        .container {
            display: grid;
            grid-template-columns: 310px 1fr;
            height: 100vh;
            background: #fff;
        }
        .sidebar {
            background: #fff;
            border-right: 1px solid var(--border-color);
            display: flex; flex-direction: column;
            min-height: 0;
        }
        .header {
            padding: 1.3rem 1.4rem;
            border-bottom: 1px solid var(--border-color);
            display: flex; justify-content: space-between; align-items: center;
            background: linear-gradient(135deg, #f6f7ff, #eef3ff);
        }
        .header h1 {
            font-size: 1.35rem; font-weight: 800; letter-spacing: -0.3px;
            color: var(--brand-700);
            display: flex; align-items: center; gap: 10px;
        }
        .header h1 i { color: var(--brand-500); }
        .back-to-dashboard-btn {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px;
            color: var(--brand-600); text-decoration: none;
            border-radius: 50%;
            border: 1.5px solid var(--line);
            background: #fff;
            transition: all var(--t-fast);
        }
        .back-to-dashboard-btn:hover {
            background: var(--brand-600); color: #fff;
            border-color: var(--brand-600);
            transform: translateX(-2px);
        }
        .search-container { padding: 0.9rem 1rem; border-bottom: 1px solid var(--border-color); }
        .search-input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.4rem;
            border: 1.5px solid var(--border-color);
            border-radius: var(--radius-pill);
            font-size: 0.92rem;
            background: var(--background-color);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 512 512' fill='%235b6478'%3E%3Cpath d='M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: 0.9rem center;
            background-size: 15px;
            transition: all var(--t-fast);
        }
        .search-input:focus { background-color: #fff; }
        .contacts-list { overflow-y: auto; flex-grow: 1; }
        .contact {
            padding: 0.95rem 1.1rem;
            display: flex; align-items: center; gap: 0.9rem;
            border-bottom: 1px solid #f0f2f9;
            cursor: pointer;
            transition: background var(--t-fast), transform var(--t-fast);
            text-decoration: none; color: inherit;
            position: relative;
        }
        .contact::before {
            content: '';
            position: absolute; left: 0; top: 0; bottom: 0;
            width: 4px; background: var(--gradient-brand);
            transform: scaleY(0);
            transition: transform var(--t-fast);
        }
        .contact:hover { background: #f6f7fc; }
        .contact.active { background: #eef1ff; }
        .contact.active::before, .contact:hover::before { transform: scaleY(1); }
        .contact-avatar {
            width: 42px; height: 42px;
            background: var(--gradient-brand);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 700; font-size: 0.95rem;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(26, 35, 126, 0.25);
        }
        .contact-info { flex-grow: 1; min-width: 0; }
        .contact-name { font-weight: 700; color: var(--ink); font-size: 0.96rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .contact-status { font-size: 0.78rem; color: var(--ink-soft); font-weight: 500; }
        .chat-area { display: flex; flex-direction: column; height: 100%; min-width: 0; background: var(--background-color); }
        .chat-header {
            padding: 0.9rem 1.4rem;
            border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; gap: 0.9rem;
            background: #fff;
            box-shadow: 0 2px 10px rgba(16, 26, 94, 0.05);
            z-index: 1;
        }
        .chat-messages {
            flex-grow: 1;
            padding: 1.6rem 1.8rem;
            overflow-y: auto;
            display: flex; flex-direction: column;
            gap: 0.85rem;
            background:
                radial-gradient(600px 300px at 90% 0%, rgba(57, 73, 171, 0.06), transparent 60%),
                var(--background-color);
        }
        .message {
            max-width: 68%;
            padding: 0.8rem 1.05rem;
            border-radius: 16px;
            position: relative;
            word-break: break-word;
            font-size: 0.96rem;
            line-height: 1.5;
            animation: slide-in-right 0.3s var(--ease) both;
            box-shadow: 0 2px 8px rgba(16, 26, 94, 0.08);
        }
        .message-sent {
            background: var(--message-sent);
            color: #fff;
            align-self: flex-end;
            border-bottom-right-radius: 6px;
        }
        .message-received {
            background: var(--message-received);
            color: var(--ink);
            align-self: flex-start;
            border: 1px solid var(--border-color);
            border-bottom-left-radius: 6px;
        }
        .message-time { font-size: 0.72rem; opacity: 0.75; margin-top: 0.45rem; text-align: right; font-weight: 500; }
        .chat-input-container {
            padding: 1rem 1.3rem;
            border-top: 1px solid var(--border-color);
            display: flex; gap: 0.9rem; align-items: center;
            background: #fff;
        }
        .chat-input {
            flex-grow: 1;
            padding: 0.9rem 1.2rem;
            border: 1.5px solid var(--border-color);
            border-radius: var(--radius-pill);
            font-size: 0.97rem;
            resize: none;
            max-height: 120px;
            background: var(--background-color);
        }
        .send-button {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 0.9rem 1.6rem;
            background: var(--gradient-brand);
            color: white; border: none;
            border-radius: var(--radius-pill);
            cursor: pointer; font-weight: 700; font-size: 0.95rem;
            box-shadow: 0 8px 18px rgba(26, 35, 126, 0.3);
            transition: transform var(--t-fast), box-shadow var(--t-fast), filter var(--t-fast);
        }
        .send-button:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(26, 35, 126, 0.4); filter: brightness(1.06); }
        .empty-state { text-align: center; color: var(--ink-soft); padding: 2.5rem 1.5rem; font-weight: 500; }
        .empty-state i { display: block; font-size: 2.4rem; color: var(--brand-400); margin-bottom: 0.8rem; opacity: 0.8; }
        @media (max-width: 768px) {
            .container { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
            .sidebar { max-height: 40vh; }
            .message { max-width: 85%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="header">
                <h1>Messages</h1>
                <a href="dashboard.php" class="back-to-dashboard-btn" aria-label="Back to dashboard">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            <div class="search-container">
                <input type="text" class="search-input" id="contactSearch" placeholder="Search contacts...">
            </div>
            <div class="contacts-list" id="contactsList">
                <?php if (empty($contacts)): ?>
                    <div class="empty-state">No other users yet. Ask a friend to sign up!</div>
                <?php endif; ?>
                <?php foreach ($contacts as $c): ?>
                    <?php
                    $initials = '';
                    $nameParts = preg_split('/\s+/', trim($c['fullname']));
                    foreach (array_slice($nameParts, 0, 2) as $part) {
                        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
                    }
                    $isActive = $withUser && $withUser['id'] === $c['id'];
                    ?>
                    <a href="direct_messaging.php?with=<?= e(urlencode($c['username'])) ?>"
                       class="contact<?= $isActive ? ' active' : '' ?>"
                       data-name="<?= e(mb_strtolower($c['fullname'] . ' ' . $c['username'])) ?>">
                        <div class="contact-avatar"><?= e($initials) ?></div>
                        <div class="contact-info">
                            <div class="contact-name"><?= e($c['fullname']) ?></div>
                            <div class="contact-status">@<?= e($c['username']) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="chat-area">
            <?php if (!$withUser): ?>
                <div class="empty-state" style="margin: auto;">
                    <p>Select a contact to start messaging.</p>
                </div>
            <?php else: ?>
                <div class="chat-header">
                    <div class="contact-avatar"><?= e(mb_strtoupper(mb_substr($withUser['fullname'], 0, 1))) ?></div>
                    <div class="contact-info">
                        <div class="contact-name"><?= e($withUser['fullname']) ?></div>
                        <div class="contact-status">@<?= e($withUser['username']) ?></div>
                    </div>
                </div>

                <?php if ($errorMessage): ?><div class="flash flash-error" style="margin: 1rem 1.5rem 0;"><?= e($errorMessage) ?></div><?php endif; ?>

                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($messages)): ?>
                        <div class="empty-state">No messages yet. Say hello!</div>
                    <?php endif; ?>
                    <?php foreach ($messages as $m): ?>
                        <?php $mine = ((int) $m['sender_id'] === $meId); ?>
                        <div class="message <?= $mine ? 'message-sent' : 'message-received' ?>">
                            <div class="message-content"><?= e($m['body']) ?></div>
                            <div class="message-time"><?= e(date('g:i A', strtotime($m['created_at']))) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form class="chat-input-container" method="POST" action="direct_messaging.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="recipient" value="<?= e($withUser['username']) ?>">
                    <textarea class="chat-input" name="body" placeholder="Type your message..." rows="1" maxlength="2000" required></textarea>
                    <button type="submit" class="send-button">
                        <i class="fas fa-paper-plane"></i> Send
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // Client-side contact search.
        var searchInput = document.getElementById('contactSearch');
        searchInput.addEventListener('input', function () {
            var query = searchInput.value.toLowerCase();
            document.querySelectorAll('#contactsList .contact').forEach(function (contact) {
                contact.style.display = contact.getAttribute('data-name').indexOf(query) !== -1 ? '' : 'none';
            });
        });

        // Poll for new messages every 5 seconds while a conversation is open.
        <?php if ($withUser): ?>
        var chatBox = document.getElementById('chatMessages');
        var lastCount = chatBox.querySelectorAll('.message').length;
        setInterval(function () {
            fetch('direct_messaging.php?ajax=1&with=<?= e(urlencode($withUser['username'])) ?>', {
                headers: { 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.messages.length !== lastCount) {
                    window.location.reload();
                }
            })
            .catch(function () { /* keep polling silently */ });
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>
