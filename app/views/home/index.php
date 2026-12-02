<?php
// app/views/home/index.php — public 3D landing page (rendered by HomeController::index)
// Describes only features that exist in the app today.

$asset = fn(string $p): string => Auth::base('assets/' . $p) . '?v=' . filemtime(ROOT . '/public/assets/' . $p);

$features = [
    ['bi-person-lines-fill', 'Clients & Leads', 'Capture leads, follow up on time, and convert them into clients with one click. Every client keeps their projects, invoices and files together.'],
    ['bi-kanban',            'Projects, Tasks & Milestones', 'Plan the work, set budgets and deadlines, tick off tasks and milestones, and watch project progress update itself.'],
    ['bi-shield-check',      'ScopeGuard', 'Clients request extra work, you send the cost and time, and nothing changes until they approve. No more silent scope creep.'],
    ['bi-receipt',           'Invoices & Payments', 'Create invoices with line items, record full or partial payments, and see at a glance what is paid, due or overdue.'],
    ['bi-folder2-open',      'Project Files', 'Upload briefs, designs and deliverables per project. Share them with the client or keep them private, and preview without downloading.'],
    ['bi-bar-chart-line',    'Dashboard & Reports', 'See active projects, revenue and deadlines in one view, then export project and financial reports to CSV or PDF.'],
];

$audiences = [
    ['bi-laptop', 'Freelancers', 'One home for every client and project.', [
        'Stop juggling spreadsheets, chats and notes',
        'Get extra work approved and paid for',
        'Know exactly who owes you what',
    ]],
    ['bi-code-slash', 'Software developers', 'Ship work without losing track.', [
        'Break projects into tasks and milestones',
        'Keep specs and deliverables with the project',
        'See progress before the client asks',
    ]],
    ['bi-buildings', 'Small agencies', 'Run many clients like a bigger team.', [
        'Every client, project and invoice in one place',
        'Revenue and outstanding payments at a glance',
        'Exportable reports for planning',
    ]],
    ['bi-person-heart', 'Clients', 'Clear progress, no surprises.', [
        'Follow your project’s progress any time',
        'Download the files shared with you',
        'Request changes and approve the cost first',
    ]],
];

$steps = [
    ['bi-person-plus', 'Add your clients', 'Create a client or convert a lead in seconds.'],
    ['bi-diagram-3',   'Plan the project', 'Set the budget and deadline, then add tasks and milestones.'],
    ['bi-arrow-left-right', 'Collaborate safely', 'Share files and handle change requests with ScopeGuard.'],
    ['bi-cash-coin',   'Invoice & get paid', 'Send invoices, record payments and export reports.'],
];

$problems = [
    ['Client details scattered across apps', 'One profile per client with projects, invoices and files'],
    ['Deadlines slipping between projects', 'Milestones, deadlines and live progress for every project'],
    ['“Small” extra requests that quietly grow', 'ScopeGuard: a written estimate the client approves first'],
    ['Payments tracked by hand', 'Invoices, partial payments and overdue alerts in one place'],
    ['Documents lost in email threads', 'Files organised per project, shared or private'],
    ['No single view of the business', 'A dashboard and exportable reports'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syncora — Clients, projects and payments in sync</title>
    <meta name="description" content="Syncora is a client and project management workspace for freelancers, developers, small agencies and their clients.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= $asset('css/home.css') ?>">
    <script src="<?= $asset('js/home.js') ?>" defer></script>
</head>
<body class="hm">

<a class="hm-skip" href="#main">Skip to content</a>

<!-- Soft background: drifting pastel clouds + white silk wisps -->
<div class="hm-sky" aria-hidden="true">
    <span class="hm-cloud hm-cloud-1"></span>
    <span class="hm-cloud hm-cloud-2"></span>
    <span class="hm-cloud hm-cloud-3"></span>
    <span class="hm-cloud hm-cloud-4"></span>
    <svg class="hm-wisps" viewBox="0 0 1440 1000" preserveAspectRatio="none">
        <g fill="none" stroke="#FFFFFF" stroke-linecap="round">
            <path class="w1" d="M180,-20 C240,180 120,300 210,460 S330,720 250,1020" stroke-width="1.6"/>
            <path class="w2" d="M205,-20 C270,170 150,320 235,470 S360,740 290,1020" stroke-width="0.9"/>
            <path class="w3" d="M520,-20 C470,160 600,280 540,430 S420,700 520,1020" stroke-width="1.8"/>
            <path class="w1" d="M548,-20 C500,170 630,300 565,445 S455,720 552,1020" stroke-width="0.8"/>
            <path class="w2" d="M760,-20 C820,200 700,330 790,500 S900,760 820,1020" stroke-width="2.2"/>
            <path class="w3" d="M790,-20 C850,210 735,345 818,510 S935,770 858,1020" stroke-width="1"/>
            <path class="w1" d="M1040,-20 C980,150 1110,290 1050,450 S940,690 1060,1020" stroke-width="1.5"/>
            <path class="w2" d="M1070,-20 C1010,160 1140,300 1080,460 S975,700 1095,1020" stroke-width="0.7"/>
            <path class="w3" d="M1300,-20 C1360,170 1250,330 1330,500 S1420,760 1350,1020" stroke-width="1.4"/>
            <path class="w1" d="M60,-20 C20,200 110,360 50,560 S-10,820 70,1020" stroke-width="1"/>
        </g>
    </svg>
</div>

<header class="hm-nav" data-nav>
    <a class="hm-brand" href="<?= Auth::base('') ?>" aria-label="Syncora home">
        <span class="hm-logo"><i class="bi bi-layers-half"></i></span>
        Syncora
    </a>
    <nav class="hm-links" aria-label="Sections">
        <a href="#features">Features</a>
        <a href="#who">Who it’s for</a>
        <a href="#how">How it works</a>
        <a href="#why">Why Syncora</a>
    </nav>
    <div class="hm-nav-cta">
        <a class="hm-btn hm-btn-ghost" href="<?= Auth::base('portal') ?>">Log in</a>
        <a class="hm-btn hm-btn-dark" href="<?= Auth::base('signup?role=freelancer') ?>">Get started</a>
    </div>
</header>

<main id="main">
    <!-- Hero -->
    <section class="hm-hero">
        <div class="hm-hero-copy" data-reveal>
            <span class="hm-eyebrow"><i class="bi bi-stars"></i> Client &amp; project management, simplified</span>
            <h1>Your clients, projects and payments, <span class="hm-grad">finally in sync.</span></h1>
            <p class="hm-lead">
                Syncora brings clients, leads, projects, tasks, change requests, invoices and files into one calm workspace,
                so you spend less time chasing details and more time doing great work.
            </p>
            <div class="hm-cta">
                <a class="hm-btn hm-btn-dark hm-btn-lg" href="<?= Auth::base('signup?role=freelancer') ?>">
                    <i class="bi bi-rocket-takeoff"></i> Start as a freelancer
                </a>
                <a class="hm-btn hm-btn-glass hm-btn-lg" href="<?= Auth::base('signup?role=client') ?>">
                    <i class="bi bi-person-check"></i> Join as a client
                </a>
            </div>
            <p class="hm-sub">Already have an account? <a href="<?= Auth::base('portal') ?>">Log in</a></p>
        </div>

        <!-- 3D scene: a sample workspace, tilts with the pointer -->
        <div class="hm-scene" data-scene role="img" aria-label="Preview of the Syncora workspace: a dashboard, a project at 68 percent, a ScopeGuard change request and a paid invoice">
            <div class="hm-stack" data-stack>
                <div class="hm-panel hm-panel-base">
                    <div class="hm-panel-head">
                        <span class="hm-dots"><i></i><i></i><i></i></span>
                        <span>Dashboard</span>
                    </div>
                    <div class="hm-mini-stats">
                        <div><small>Active projects</small><strong>8</strong></div>
                        <div><small>Open tasks</small><strong>23</strong></div>
                        <div><small>Collected</small><strong>৳1.2L</strong></div>
                    </div>
                    <div class="hm-bars">
                        <span style="--h:38%"></span><span style="--h:55%"></span><span style="--h:46%"></span>
                        <span style="--h:72%"></span><span style="--h:64%"></span><span style="--h:88%"></span>
                        <span style="--h:76%"></span>
                    </div>
                </div>

                <div class="hm-card hm-card-project">
                    <div class="hm-card-top"><i class="bi bi-kanban"></i> Acme Shop</div>
                    <div class="hm-progress"><span style="--p:68%"></span></div>
                    <div class="hm-card-meta"><span>68% complete</span><span>Due Dec 27</span></div>
                    <ul class="hm-checks">
                        <li class="done"><i class="bi bi-check-circle-fill"></i> Product pages</li>
                        <li class="done"><i class="bi bi-check-circle-fill"></i> Cart &amp; checkout</li>
                        <li><i class="bi bi-circle"></i> Payment gateway</li>
                    </ul>
                </div>

                <div class="hm-card hm-card-scope">
                    <div class="hm-card-top"><i class="bi bi-shield-check"></i> ScopeGuard</div>
                    <strong class="hm-card-title">Multi-currency checkout</strong>
                    <div class="hm-delta"><span>+৳18,000</span><span>+6 days</span></div>
                    <div class="hm-actions"><span class="ok">Approve</span><span>Reject</span></div>
                </div>

                <div class="hm-card hm-card-invoice">
                    <div class="hm-card-top"><i class="bi bi-receipt"></i> INV-0042</div>
                    <strong class="hm-amount">৳20,000</strong>
                    <span class="hm-paid"><i class="bi bi-check2"></i> Paid</span>
                </div>

                <div class="hm-chip hm-chip-file"><i class="bi bi-file-earmark-pdf"></i> brief.pdf · shared</div>
                <div class="hm-chip hm-chip-milestone"><i class="bi bi-flag"></i> Beta launch · 3 days</div>
            </div>
        </div>
    </section>

    <!-- What it does -->
    <section class="hm-section" id="features">
        <header class="hm-head" data-reveal>
            <span class="hm-kicker">What Syncora does</span>
            <h2>Everything a client project needs, in one place</h2>
            <p>From the first lead to the final payment, every step of your work lives in a single, organised workspace.</p>
        </header>
        <div class="hm-features">
            <?php foreach ($features as $i => [$icon, $title, $text]): ?>
                <article class="hm-feature" data-tilt data-reveal style="--d:<?= $i * 70 ?>ms">
                    <span class="hm-icon"><i class="bi <?= $icon ?>"></i></span>
                    <h3><?= $title ?></h3>
                    <p><?= $text ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Who it's for -->
    <section class="hm-section" id="who">
        <header class="hm-head" data-reveal>
            <span class="hm-kicker">Who can use it</span>
            <h2>Made for the people who build, and the people they build for</h2>
            <p>Freelancers and teams run their business in Syncora. Their clients get their own login to follow along.</p>
        </header>
        <div class="hm-audience">
            <?php foreach ($audiences as $i => [$icon, $title, $tag, $points]): ?>
                <article class="hm-person" data-tilt data-reveal style="--d:<?= $i * 80 ?>ms">
                    <span class="hm-icon hm-icon-lg"><i class="bi <?= $icon ?>"></i></span>
                    <h3><?= $title ?></h3>
                    <p class="hm-tag"><?= $tag ?></p>
                    <ul>
                        <?php foreach ($points as $pt): ?>
                            <li><i class="bi bi-check2"></i> <?= $pt ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- How it works -->
    <section class="hm-section" id="how">
        <header class="hm-head" data-reveal>
            <span class="hm-kicker">How it works</span>
            <h2>Four steps from first hello to final payment</h2>
        </header>
        <ol class="hm-steps">
            <?php foreach ($steps as $i => [$icon, $title, $text]): ?>
                <li class="hm-step" data-reveal style="--d:<?= $i * 90 ?>ms">
                    <span class="hm-step-cube" aria-hidden="true">
                        <span class="f"><?= $i + 1 ?></span><span class="t"></span><span class="s"></span>
                    </span>
                    <i class="bi <?= $icon ?> hm-step-icon" aria-hidden="true"></i>
                    <h3><?= $title ?></h3>
                    <p><?= $text ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <!-- How it helps -->
    <section class="hm-section" id="why">
        <header class="hm-head" data-reveal>
            <span class="hm-kicker">How it helps</span>
            <h2>The everyday headaches Syncora takes away</h2>
        </header>
        <div class="hm-why" data-reveal>
            <?php foreach ($problems as [$before, $after]): ?>
                <div class="hm-why-row">
                    <span class="hm-before"><i class="bi bi-x-circle" aria-hidden="true"></i> <?= $before ?></span>
                    <i class="bi bi-arrow-right hm-why-arrow" aria-hidden="true"></i>
                    <span class="hm-after"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= $after ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Closing CTA -->
    <section class="hm-final" data-reveal>
        <div class="hm-final-card">
            <h2>Ready to bring your work into sync?</h2>
            <p>Create your free account in a minute. Invite your clients whenever you’re ready.</p>
            <div class="hm-cta hm-cta-center">
                <a class="hm-btn hm-btn-dark hm-btn-lg" href="<?= Auth::base('signup?role=freelancer') ?>">
                    <i class="bi bi-rocket-takeoff"></i> Get started
                </a>
                <a class="hm-btn hm-btn-glass hm-btn-lg" href="<?= Auth::base('portal') ?>">
                    <i class="bi bi-box-arrow-in-right"></i> Log in
                </a>
            </div>
        </div>
    </section>
</main>

<footer class="hm-footer">
    <span class="hm-brand hm-brand-sm"><span class="hm-logo"><i class="bi bi-layers-half"></i></span> Syncora</span>
    <span>Client &amp; project management for freelancers, developers and small agencies.</span>
    <span>&copy; <?= date('Y') ?> Syncora</span>
</footer>

</body>
</html>
