<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Virtual Study Groups and Social Learning Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        body {
            background: var(--gradient-glow);
            background-attachment: fixed;
            min-height: 100vh;
            color: var(--ink);
        }
        .container { max-width: 1200px; margin: 30px auto; padding: 20px; }
        .header {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            padding: 20px 32px;
            border-radius: var(--radius-lg);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            margin-bottom: 26px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.8);
            animation: fade-up 0.45s var(--ease) both;
        }
        .header h1 {
            font-size: 23px;
            font-weight: 800;
            letter-spacing: -0.3px;
            line-height: 1.3;
            color: var(--brand-700);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .header h1::before {
            content: '\f501';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 26px;
            background: var(--gradient-brand);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .user-profile { display: flex; align-items: center; gap: 14px; flex-shrink: 0; }
        .user-avatar {
            position: relative;
            width: 46px; height: 46px; border-radius: 50%;
            background: var(--gradient-brand);
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 19px;
            box-shadow: 0 6px 16px rgba(26, 35, 126, 0.35);
        }
        .user-avatar::after {
            content: '';
            position: absolute; right: 1px; bottom: 1px;
            width: 11px; height: 11px; border-radius: 50%;
            background: #43a047; border: 2.5px solid #fff;
            animation: pulse-dot 2.4s ease-in-out infinite;
        }
        .username-label { font-weight: 700; color: var(--brand-700); font-size: 15.5px; }
        .logout-btn {
            display: inline-flex; align-items: center; gap: 8px;
            background: linear-gradient(135deg, #ff5252, #e91e63);
            color: white; padding: 10px 20px; border-radius: var(--radius-pill);
            text-decoration: none; font-weight: 700; font-size: 14.5px;
            box-shadow: 0 8px 18px rgba(233, 30, 99, 0.35);
            transition: transform var(--t-fast), box-shadow var(--t-fast), filter var(--t-fast);
        }
        .logout-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(233, 30, 99, 0.45); filter: brightness(1.05); }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 22px;
        }
        .feature-card {
            position: relative;
            background: rgba(255, 255, 255, 0.97);
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: var(--radius-lg);
            padding: 28px 24px 26px;
            transition: transform var(--t), box-shadow var(--t), border-color var(--t);
            cursor: pointer;
            display: flex; flex-direction: column;
            align-items: center; text-align: center;
            box-shadow: var(--shadow-sm);
            text-decoration: none; color: inherit;
            overflow: hidden;
            animation: fade-up 0.5s var(--ease) both;
        }
        .feature-card:nth-child(1) { animation-delay: 0.05s; }
        .feature-card:nth-child(2) { animation-delay: 0.12s; }
        .feature-card:nth-child(3) { animation-delay: 0.19s; }
        .feature-card:nth-child(4) { animation-delay: 0.26s; }
        .feature-card:nth-child(5) { animation-delay: 0.33s; }
        .feature-card:nth-child(6) { animation-delay: 0.40s; }
        .feature-card::after {
            content: '\f061';
            font-family: 'Font Awesome 6 Free'; font-weight: 900;
            position: absolute; top: 18px; right: 20px;
            font-size: 14px; color: var(--brand-400);
            opacity: 0; transform: translate(-6px, 6px);
            transition: opacity var(--t), transform var(--t);
        }
        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(92, 107, 192, 0.4);
        }
        .feature-card:hover::after { opacity: 1; transform: translate(0, 0); }
        .feature-card.disabled { cursor: not-allowed; opacity: 0.78; }
        .feature-card.disabled:hover { transform: none; box-shadow: var(--shadow-sm); }
        .feature-card.disabled::after { display: none; }
        .feature-icon {
            font-size: 34px; margin-bottom: 18px;
            height: 78px; width: 78px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 26px;
            background: linear-gradient(140deg, #e8eaf6, #dce7ff);
            color: var(--brand-600);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.9), 0 8px 18px rgba(26, 35, 126, 0.12);
            transition: transform var(--t), background var(--t), color var(--t);
        }
        .feature-card:hover .feature-icon {
            transform: translateY(-3px) rotate(-4deg) scale(1.05);
            background: var(--gradient-brand);
            color: #fff;
        }
        .feature-title {
            font-size: 21px; font-weight: 800; letter-spacing: -0.2px;
            margin-bottom: 8px; color: var(--brand-700);
        }
        .feature-description { font-size: 14.5px; color: var(--ink-soft); line-height: 1.65; }
        .coming-soon { margin-top: 14px; }
        @media (max-width: 768px) {
            .container { margin: 15px auto; padding: 12px; }
            .header { flex-direction: column; text-align: center; padding: 22px 18px; }
            .header h1 { font-size: 19px; justify-content: center; }
            .features-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Virtual Study Groups and Social Learning Platform</h1>
            <div class="user-profile">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <span class="username-label"><?= e(current_username()) ?></span>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <div class="features-grid">
            <a href="direct_messaging.php" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <h3 class="feature-title">Direct Messaging</h3>
                <p class="feature-description">Connect with peers and mentors through our messaging system</p>
            </a>

            <a href="interactive_classes.php" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <h3 class="feature-title">Interactive Classes</h3>
                <p class="feature-description">Join live workshops and classes with interactive learning experiences</p>
            </a>

            <a href="social_integration.php" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-share-alt"></i>
                </div>
                <h3 class="feature-title">Social Integration</h3>
                <p class="feature-description">Share your achievements and connect with your social networks</p>
            </a>

            <a href="collaborative_tools.php" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h3 class="feature-title">Collaborative Tools</h3>
                <p class="feature-description">Work together with powerful collaboration features and shared workspaces</p>
            </a>

            <div class="feature-card disabled" aria-disabled="true">
                <div class="feature-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <h3 class="feature-title">Gamified Learning</h3>
                <p class="feature-description">Learn while having fun with points, badges, and achievements</p>
                <span class="coming-soon">Coming soon</span>
            </div>

            <div class="feature-card disabled" aria-disabled="true">
                <div class="feature-icon">
                    <i class="fas fa-users-class"></i>
                </div>
                <h3 class="feature-title">Study Groups</h3>
                <p class="feature-description">Join or create virtual study groups to learn together with peers</p>
                <span class="coming-soon">Coming soon</span>
            </div>
        </div>
    </div>
</body>
</html>
