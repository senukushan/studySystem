<?php
require_once __DIR__ . '/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Integration - Virtual Study Groups Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a237e;
            --secondary-color: #3949ab;
            --accent-color: #7986cb;
            --background-color: rgb(169, 171, 172);
            --card-hover: rgb(195, 196, 202);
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
        .header h1 { font-size: 32px; margin: 0 0 20px 0; text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2); }
        .back-to-dashboard-btn { display: inline-flex; align-items: center; padding: 12px 24px; background-color: white; color: var(--primary-color); text-decoration: none; border-radius: 25px; font-weight: bold; transition: all 0.3s ease; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); }
        .back-to-dashboard-btn i { margin-right: 8px; }
        .back-to-dashboard-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2); }
        .integration-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 30px; }
        .integration-card {
            background: white;
            padding: 26px;
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow-sm);
            transition: transform var(--t), box-shadow var(--t), border-color var(--t);
            position: relative; overflow: hidden;
            animation: fade-up 0.5s var(--ease) both;
        }
        .integration-card:nth-child(2) { animation-delay: 0.08s; }
        .integration-card:nth-child(3) { animation-delay: 0.16s; }
        .integration-card:nth-child(4) { animation-delay: 0.24s; }
        .integration-card::before {
            content: ''; position: absolute; top: 0; left: 0;
            width: 100%; height: 4px;
            background: var(--gradient-brand);
            transform: scaleX(0); transform-origin: left;
            transition: transform var(--t);
        }
        .integration-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); border-color: rgba(121, 134, 203, 0.5); }
        .integration-card:hover::before { transform: scaleX(1); }
        .integration-card h3 {
            font-size: 20px; font-weight: 800; letter-spacing: -0.2px;
            color: var(--primary-color); margin-bottom: 14px;
            display: flex; align-items: center; gap: 12px;
        }
        .integration-card h3 i {
            font-size: 18px; color: white;
            width: 42px; height: 42px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            border-radius: 13px;
            background: var(--gradient-brand);
            box-shadow: 0 6px 14px rgba(26, 35, 126, 0.25);
            transition: transform var(--t);
        }
        .integration-card:hover h3 i { transform: rotate(-6deg) scale(1.06); }
        .integration-card p { color: #666; margin: 0; line-height: 1.65; font-size: 0.94em; }
        .action-btn {
            display: inline-flex; align-items: center; gap: 8px;
            margin-top: 18px; padding: 11px 22px;
            background: var(--gradient-brand);
            color: white; text-decoration: none;
            border-radius: var(--radius-pill);
            font-weight: 700; font-size: 0.92rem;
            box-shadow: 0 8px 16px rgba(26, 35, 126, 0.28);
            transition: transform var(--t-fast), box-shadow var(--t-fast), filter var(--t-fast);
        }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 22px rgba(26, 35, 126, 0.38); filter: brightness(1.06); }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .header { padding: 15px; }
            .header h1 { font-size: 24px; }
            .integration-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-users"></i> Social Integration Hub</h1>
            <a href="dashboard.php" class="back-to-dashboard-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="integration-grid">
            <div class="integration-card">
                <h3><i class="fas fa-user-friends"></i> Connect with Peers</h3>
                <p>Find and connect with like-minded students, share experiences, and build your academic network. Join our vibrant community of learners!</p>
                <a href="https://www.linkedin.com/school/the-open-university-of-sri-lanka/posts/?feedView=all" class="action-btn" target="_blank" rel="noopener noreferrer">Visit Page</a>
            </div>

            <div class="integration-card">
                <h3><i class="fas fa-share-alt"></i> Share Your Progress</h3>
                <p>Showcase your achievements, milestones, and learning journey. Inspire others and get inspired by fellow students' success stories.</p>
                <span class="coming-soon">Coming soon</span>
            </div>

            <div class="integration-card">
                <h3><i class="fas fa-users-cog"></i> Join Study Groups</h3>
                <p>Collaborate in focused study groups, participate in group discussions, and enhance your learning through peer interaction.</p>
                <span class="coming-soon">Coming soon</span>
            </div>

            <div class="integration-card">
                <h3><i class="fas fa-calendar-alt"></i> Virtual Events</h3>
                <p>Participate in online study sessions, workshops, and educational events. Connect with experts and expand your knowledge.</p>
                <span class="coming-soon">Coming soon</span>
            </div>
        </div>
    </div>
</body>
</html>
