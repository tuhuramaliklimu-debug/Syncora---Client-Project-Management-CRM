<?php
// routes/web.php — Syncora route definitions
//
// Format: [ HTTP_METHOD, URI_PATH, ControllerClass, methodName ]
//
// URI_PATH is matched against the request URI after stripping the
// application base directory (e.g. /Syncora/public), so routes are
// written as simple /slug paths.
//
// Add new routes here — the front controller (public/index.php)
// will dispatch them automatically.

return [

    // ── Authentication ────────────────────────────────────────────────────────
    ['GET',  '/portal',               'AuthController', 'selectRole'],
    ['GET',  '/select-role',          'AuthController', 'selectRole'],
    ['GET',  '/signup',               'AuthController', 'signupForm'],
    ['POST', '/signup',               'AuthController', 'signup'],
    ['GET',  '/login',                'AuthController', 'loginForm'],
    ['POST', '/login',                'AuthController', 'login'],
    ['GET',  '/logout',               'AuthController', 'logout'],

    // ── Google OAuth 2.0 ──────────────────────────────────────────────────────
    ['GET',  '/auth/google',          'AuthController', 'googleRedirect'],
    ['GET',  '/login/google',         'AuthController', 'googleRedirect'],
    ['GET',  '/auth/google/callback', 'AuthController', 'googleCallback'],

    // ── Dashboard ─────────────────────────────────────────────────────────────
    ['GET',  '/',                     'DashboardController', 'index'],
    ['GET',  '/dashboard',            'DashboardController', 'index'],
    ['POST', '/dashboard/seed-demo',  'DashboardController', 'seedDemo'],

    // ── Clients ───────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Leads ─────────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Projects ──────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Tasks ─────────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Milestones ────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── ScopeGuard ────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Invoices ──────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Files ─────────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

    // ── Reports ───────────────────────────────────────────────────────────────
    // (controllers to be built in Phase 6)

];
