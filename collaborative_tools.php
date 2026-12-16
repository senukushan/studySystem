<?php
require_once __DIR__ . '/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collaborative Tools - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a237e;
            --secondary-color: #3949ab;
            --accent-color: #7986cb;
            --hover-color: #e8eaf6;
            --background-color: #f4f4f9;
        }
        body {
            font-family: 'Segoe UI', -apple-system, sans-serif;
            background: var(--gradient-glow);
            background-attachment: fixed;
            margin: 0; padding: 24px; line-height: 1.6;
        }
        .container {
            max-width: 1200px; margin: 0 auto;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(12px);
            padding: 32px;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(255, 255, 255, 0.85);
            animation: fade-up 0.45s var(--ease) both;
        }
        .header { text-align: center; margin-bottom: 40px; padding: 20px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 10px; color: white; }
        .header h1 { font-size: 32px; margin: 0 0 20px 0; text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2); display: flex; align-items: center; justify-content: center; gap: 10px; }
        .back-to-dashboard-btn { display: inline-flex; align-items: center; padding: 12px 24px; background-color: white; color: var(--primary-color); text-decoration: none; border-radius: 25px; font-weight: bold; transition: all 0.3s ease; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); }
        .back-to-dashboard-btn i { margin-right: 8px; }
        .back-to-dashboard-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2); }
        .tools-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 30px; }
        .tool-card {
            background: white;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 26px;
            transition: transform var(--t), box-shadow var(--t), border-color var(--t);
            position: relative; overflow: hidden;
            animation: fade-up 0.5s var(--ease) both;
        }
        .tool-card:nth-child(2) { animation-delay: 0.08s; }
        .tool-card:nth-child(3) { animation-delay: 0.16s; }
        .tool-card:nth-child(4) { animation-delay: 0.24s; }
        .tool-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); border-color: rgba(121, 134, 203, 0.55); }
        .tool-icon {
            font-size: 1.9em;
            color: white;
            width: 64px; height: 64px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 20px;
            background: var(--gradient-brand);
            margin-bottom: 16px;
            box-shadow: 0 8px 18px rgba(26, 35, 126, 0.28);
            transition: transform var(--t);
        }
        .tool-card:hover .tool-icon { transform: rotate(-6deg) scale(1.06); }
        .tool-name { font-size: 20px; color: var(--primary-color); margin-bottom: 10px; font-weight: 800; letter-spacing: -0.2px; }
        .tool-description { color: #666; margin-bottom: 20px; font-size: 0.92em; line-height: 1.65; }
        .tool-action {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 22px;
            background: var(--gradient-brand);
            color: white; text-decoration: none;
            border-radius: var(--radius-pill);
            font-weight: 700; font-size: 0.92rem;
            box-shadow: 0 8px 16px rgba(26, 35, 126, 0.28);
            transition: transform var(--t-fast), box-shadow var(--t-fast), filter var(--t-fast);
        }
        .tool-action:hover { transform: translateY(-2px); box-shadow: 0 12px 22px rgba(26, 35, 126, 0.38); filter: brightness(1.06); }
        .tool-status {
            position: absolute; top: 16px; right: 16px;
            padding: 5px 13px; border-radius: var(--radius-pill);
            font-size: 0.78em; font-weight: 800; letter-spacing: 0.3px;
            background: #e8f5ec; color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        .tool-status.soon { background: #fff6e0; color: #b26a00; border-color: #ffe0a3; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .header { padding: 15px; }
            .header h1 { font-size: 24px; }
            .tools-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-tools"></i> Collaborative Tools</h1>
            <a href="dashboard.php" class="back-to-dashboard-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="tools-grid">
            <div class="tool-card">
                <div class="tool-status">Live</div>
                <div class="tool-icon">
                    <i class="fas fa-chalkboard"></i>
                </div>
                <div class="tool-name">Shared Whiteboard</div>
                <div class="tool-description">
                    Collaborate in real-time with your study group using our interactive whiteboard. Draw, write, and explain concepts visually.
                </div>
                <a href="https://witeboard.com/6e746740-c5f0-11ef-a567-bbf75cb818dc" class="tool-action" target="_blank" rel="noopener noreferrer">
                    Shared Whiteboard <i class="fas fa-chalkboard"></i>
                </a>
            </div>

            <div class="tool-card">
                <div class="tool-status">Active</div>
                <div class="tool-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="tool-name">Group Chat</div>
                <div class="tool-description">
                    Connect with your study partners through instant messaging. Share ideas, ask questions, and coordinate study sessions.
                </div>
                <a href="direct_messaging.php" class="tool-action">
                    Join Chat <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="tool-card">
                <div class="tool-status soon">Coming soon</div>
                <div class="tool-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="tool-name">Document Collaboration</div>
                <div class="tool-description">
                    Work together on study materials, notes, and assignments. Edit documents simultaneously with real-time updates.
                </div>
                <span class="coming-soon">Coming soon</span>
            </div>

            <div class="tool-card">
                <div class="tool-status soon">Coming soon</div>
                <div class="tool-icon">
                    <i class="fas fa-video"></i>
                </div>
                <div class="tool-name">Video Conferencing</div>
                <div class="tool-description">
                    Host or join virtual study sessions with video, audio, and screen sharing capabilities.
                </div>
                <span class="coming-soon">Coming soon</span>
            </div>
        </div>
    </div>
</body>
</html>
