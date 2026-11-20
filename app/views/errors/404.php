<?php
// app/views/errors/404.php — Styled 404 Not Found page
// Included by the front controller when no route matches.
// Auth helpers are already loaded at this point, so Auth::base() is available.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Page Not Found · Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #F8FAFC;
            color: #263445;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .error-card {
            background: #FFFFFF;
            border: 1px solid #E8ECF2;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(38, 52, 69, 0.08);
            padding: 3rem 2.5rem;
            max-width: 480px;
            width: 100%;
            text-align: center;
        }

        .error-icon {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            background: #FFF2B2;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: #B8860B;
        }

        .error-code {
            font-size: 4rem;
            font-weight: 700;
            color: #E8ECF2;
            line-height: 1;
            margin-bottom: 0.5rem;
            letter-spacing: -2px;
        }

        .error-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #263445;
            margin-bottom: 0.75rem;
        }

        .error-desc {
            font-size: 0.9rem;
            color: #687586;
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .btn-home {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #263445;
            color: #FFFFFF;
            text-decoration: none;
            padding: 0.65rem 1.4rem;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 600;
            transition: background 0.15s ease;
        }

        .btn-home:hover { background: #1a2534; color: #FFFFFF; }

        .brand {
            margin-top: 2rem;
            font-size: 0.78rem;
            color: #A0AEC0;
        }

        .brand strong { color: #687586; }
    </style>
</head>
<body>

<div class="error-card">
    <div class="error-icon">
        <i class="bi bi-compass"></i>
    </div>

    <div class="error-code">404</div>
    <div class="error-title">Page Not Found</div>
    <p class="error-desc">
        The page you are looking for does not exist or may have been moved.
        Double-check the URL or return to your dashboard.
    </p>

    <?php if (class_exists('Auth') && Auth::check()): ?>
        <a href="<?= Auth::base('dashboard') ?>" class="btn-home">
            <i class="bi bi-grid-1x2-fill"></i>
            Back to Dashboard
        </a>
    <?php else: ?>
        <a href="<?= class_exists('Auth') ? Auth::base('login') : '/login' ?>" class="btn-home">
            <i class="bi bi-box-arrow-in-right"></i>
            Go to Login
        </a>
    <?php endif; ?>

    <div class="brand">Syncora <strong>CRM</strong></div>
</div>

</body>
</html>
