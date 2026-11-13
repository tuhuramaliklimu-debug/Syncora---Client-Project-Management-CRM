<?php
// app/views/auth/select-role.php — Gateway to identify as User, Client, or Customer

require_once __DIR__ . '/../../helpers/Auth.php';
Auth::start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Portal — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/auth.css') ?>">
    <style>
        .portal-container {
            width: 100%;
            max-width: 940px;
            padding: 3rem 1.5rem;
            margin: auto;
        }
        .portal-header {
            text-align: center;
            margin-bottom: 2.75rem;
        }
        .portal-header h1 {
            font-size: 1.85rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.4rem;
            letter-spacing: -0.3px;
        }
        .portal-header p {
            color: var(--muted);
            font-size: 0.95rem;
        }
        .portal-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 1.5rem;
        }
        .portal-card {
            background: #FFFFFF;
            border-radius: 14px;
            padding: 2.25rem 1.75rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            border: 1px solid #E2E8F0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: center;
        }
        .portal-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
            border-color: #CBD5E1;
        }
        .portal-icon-wrapper {
            width: 52px;
            height: 52px;
            margin: 0 auto 1.25rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .portal-icon-wrapper svg {
            width: 24px;
            height: 24px;
            stroke-width: 2;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .icon-user { background: #EBF4FC; color: var(--blue); stroke: var(--blue); }
        .icon-client { background: #EEF2FF; color: #6366F1; stroke: #6366F1; }
        .icon-customer { background: #FEF3C7; color: #D97706; stroke: #D97706; }

        .portal-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        .portal-badge {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 2px 10px;
            border-radius: 20px;
            margin-bottom: 0.85rem;
        }
        .badge-user { background: var(--yellow); color: #7D6B12; }
        .badge-client { background: var(--blue-lt); color: #1E3A5F; }
        .badge-customer { background: var(--peach); color: #8C4700; }

        .portal-desc {
            font-size: 0.88rem;
            color: var(--muted);
            line-height: 1.55;
            margin-bottom: 2rem;
            flex: 1;
        }
        .portal-actions {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .btn-portal-primary {
            background: var(--blue);
            color: #fff;
            padding: 0.65rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.88rem;
            transition: all 0.2s;
            display: block;
        }
        .btn-portal-primary:hover {
            filter: brightness(0.94);
            color: #fff;
            box-shadow: 0 4px 12px rgba(127, 171, 214, 0.35);
        }
        .btn-portal-secondary {
            background: #FFFFFF;
            color: #475569;
            border: 1.5px solid #E2E8F0;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.2s;
            display: block;
        }
        .btn-portal-secondary:hover {
            background: #F8FAFC;
            border-color: #CBD5E1;
            color: #1E293B;
        }
    </style>
</head>
<body style="min-height:100vh; display:flex; align-items:center;">

<div class="portal-container">
    <div class="portal-header">
        <div class="auth-logo" style="margin-bottom:0.4rem;">Syncora</div>
        <h1>Select Your Identity</h1>
        <p>Choose your portal to sign in or register your account</p>
    </div>

    <div class="portal-grid">
        <!-- 1. Freelancer / Agency User -->
        <div class="portal-card">
            <div>
                <div class="portal-icon-wrapper icon-user">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </div>
                <span class="portal-badge badge-user">Workspace</span>
                <h2 class="portal-title">User</h2>
                <p class="portal-desc">
                    Manage client relationships, track project progress, organize tasks, create invoices, and handle ScopeGuard requests.
                </p>
            </div>
            <div class="portal-actions">
                <a href="<?= Auth::base('login?role=freelancer') ?>" class="btn-portal-primary">Log In as User</a>
                <a href="<?= Auth::base('signup?role=freelancer') ?>" class="btn-portal-secondary">Register as User</a>
            </div>
        </div>

        <!-- 2. Client Portal -->
        <div class="portal-card">
            <div>
                <div class="portal-icon-wrapper icon-client">
                    <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                </div>
                <span class="portal-badge badge-client">Client Portal</span>
                <h2 class="portal-title">Client</h2>
                <p class="portal-desc">
                    Review assigned projects, monitor development milestones, submit ScopeGuard change requests, and pay invoices.
                </p>
            </div>
            <div class="portal-actions">
                <a href="<?= Auth::base('login?role=client') ?>" class="btn-portal-primary" style="background:#6366F1;">Log In as Client</a>
                <a href="<?= Auth::base('signup?role=client') ?>" class="btn-portal-secondary">Register as Client</a>
            </div>
        </div>

        <!-- 3. Customer Account -->
        <div class="portal-card">
            <div>
                <div class="portal-icon-wrapper icon-customer">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
                <span class="portal-badge badge-customer">Service Account</span>
                <h2 class="portal-title">Customer</h2>
                <p class="portal-desc">
                    Access your customer profile, view deliverables, monitor project communication updates, and review service status.
                </p>
            </div>
            <div class="portal-actions">
                <a href="<?= Auth::base('login?role=customer') ?>" class="btn-portal-primary" style="background:#D97706;">Log In as Customer</a>
                <a href="<?= Auth::base('signup?role=customer') ?>" class="btn-portal-secondary">Register as Customer</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
