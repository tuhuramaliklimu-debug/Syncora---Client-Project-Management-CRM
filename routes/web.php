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
    ['GET',  '/invite',               'AuthController', 'inviteForm'],
    ['POST', '/invite',               'AuthController', 'acceptInvite'],

    // ── Google OAuth 2.0 ──────────────────────────────────────────────────────
    ['GET',  '/auth/google',          'AuthController', 'googleRedirect'],
    ['GET',  '/login/google',         'AuthController', 'googleRedirect'],
    ['GET',  '/auth/google/callback', 'AuthController', 'googleCallback'],

    // ── Home (public landing; logged-in users are sent to the dashboard) ──────
    ['GET',  '/',                     'HomeController', 'index'],

    // ── Dashboard ─────────────────────────────────────────────────────────────
    ['GET',  '/dashboard',            'DashboardController', 'index'],

    // ── My Profile (always the signed-in user) ────────────────────────────────
    ['GET',  '/profile',              'ProfileController', 'show'],
    ['POST', '/profile',              'ProfileController', 'update'],
    ['POST', '/profile/password',     'ProfileController', 'changePassword'],
    ['POST', '/profile/mcp-token',    'ProfileController', 'mcpToken'],

    // Dynamic forms (created by an AI assistant through mcp/server.php)
    ['GET',  '/forms',                'FormController', 'index'],
    ['GET',  '/forms/view',           'FormController', 'view'],
    ['POST', '/forms/status',         'FormController', 'status'],
    ['POST', '/forms/delete',         'FormController', 'delete'],
    ['POST', '/forms/submit',         'FormController', 'submit'],
    ['GET',  '/forms/export',         'FormController', 'export'],

    // ── Clients ───────────────────────────────────────────────────────────────
    ['GET',  '/clients',            'ClientController', 'index'],
    ['GET',  '/clients/create',     'ClientController', 'create'],
    ['POST', '/clients/create',     'ClientController', 'store'],
    ['GET',  '/clients/view',       'ClientController', 'view'],
    ['GET',  '/clients/view/{id}',  'ClientController', 'view'],
    ['GET',  '/clients/edit',       'ClientController', 'edit'],
    ['GET',  '/clients/edit/{id}',  'ClientController', 'edit'],
    ['POST', '/clients/edit',       'ClientController', 'update'],
    ['POST', '/clients/delete',     'ClientController', 'delete'],
    ['POST', '/clients/invite',     'ClientController', 'invite'],

    // ── Leads ─────────────────────────────────────────────────────────────────
    ['GET',  '/leads',              'LeadController', 'index'],
    ['GET',  '/leads/create',       'LeadController', 'create'],
    ['POST', '/leads/create',       'LeadController', 'store'],
    ['GET',  '/leads/view',         'LeadController', 'view'],
    ['GET',  '/leads/view/{id}',    'LeadController', 'view'],
    ['GET',  '/leads/edit',         'LeadController', 'edit'],
    ['GET',  '/leads/edit/{id}',    'LeadController', 'edit'],
    ['POST', '/leads/edit',         'LeadController', 'update'],
    ['POST', '/leads/status',       'LeadController', 'status'],
    ['POST', '/leads/convert',      'LeadController', 'convert'],
    ['POST', '/leads/delete',       'LeadController', 'delete'],

    // ── Projects ──────────────────────────────────────────────────────────────
    ['GET',  '/projects',              'ProjectController', 'index'],
    ['GET',  '/projects/create',       'ProjectController', 'create'],
    ['POST', '/projects/create',       'ProjectController', 'store'],
    ['GET',  '/projects/view',         'ProjectController', 'view'],
    ['GET',  '/projects/view/{id}',    'ProjectController', 'view'],
    ['GET',  '/projects/edit',         'ProjectController', 'edit'],
    ['GET',  '/projects/edit/{id}',    'ProjectController', 'edit'],
    ['POST', '/projects/edit',         'ProjectController', 'update'],
    ['POST', '/projects/status',       'ProjectController', 'status'],
    ['POST', '/projects/recalculate',  'ProjectController', 'recalculate'],
    ['POST', '/projects/updates',      'ProjectController', 'postUpdate'],
    ['POST', '/projects/delete',       'ProjectController', 'delete'],

    // ── Tasks ─────────────────────────────────────────────────────────────────
    ['GET',  '/tasks',              'TaskController', 'index'],
    ['GET',  '/tasks/create',       'TaskController', 'create'],
    ['POST', '/tasks/create',       'TaskController', 'store'],
    ['GET',  '/tasks/view',         'TaskController', 'view'],
    ['GET',  '/tasks/view/{id}',    'TaskController', 'view'],
    ['GET',  '/tasks/edit',         'TaskController', 'edit'],
    ['GET',  '/tasks/edit/{id}',    'TaskController', 'edit'],
    ['POST', '/tasks/edit',         'TaskController', 'update'],
    ['POST', '/tasks/toggle',       'TaskController', 'toggle'],
    ['POST', '/tasks/delete',       'TaskController', 'delete'],

    // ── Milestones ────────────────────────────────────────────────────────────
    ['GET',  '/milestones',           'MilestoneController', 'index'],
    ['GET',  '/milestones/create',    'MilestoneController', 'create'],
    ['POST', '/milestones/create',    'MilestoneController', 'store'],
    ['GET',  '/milestones/view',      'MilestoneController', 'view'],
    ['GET',  '/milestones/view/{id}', 'MilestoneController', 'view'],
    ['GET',  '/milestones/edit',      'MilestoneController', 'edit'],
    ['GET',  '/milestones/edit/{id}', 'MilestoneController', 'edit'],
    ['POST', '/milestones/edit',      'MilestoneController', 'update'],
    ['POST', '/milestones/toggle',    'MilestoneController', 'toggle'],
    ['POST', '/milestones/delete',    'MilestoneController', 'delete'],

    // ── ScopeGuard ────────────────────────────────────────────────────────────
    ['GET',  '/scope-guard',            'ScopeGuardController', 'index'],
    ['GET',  '/scope-guard/create',     'ScopeGuardController', 'create'],
    ['POST', '/scope-guard/create',     'ScopeGuardController', 'store'],
    ['GET',  '/scope-guard/view',       'ScopeGuardController', 'view'],
    ['GET',  '/scope-guard/view/{id}',  'ScopeGuardController', 'view'],
    ['GET',  '/scope-guard/review',     'ScopeGuardController', 'review'],
    ['GET',  '/scope-guard/review/{id}','ScopeGuardController', 'review'],
    ['GET',  '/scope-guard/edit',       'ScopeGuardController', 'edit'],
    ['GET',  '/scope-guard/edit/{id}',  'ScopeGuardController', 'edit'],
    ['POST', '/scope-guard/edit',       'ScopeGuardController', 'update'],
    ['GET',  '/scope-guard/attachment', 'ScopeGuardController', 'attachment'],
    ['POST', '/scope-guard/estimate',   'ScopeGuardController', 'estimate'],
    ['POST', '/scope-guard/ai-draft',   'ScopeGuardController', 'aiDraft'],
    ['POST', '/scope-guard/decide',     'ScopeGuardController', 'decide'],
    ['POST', '/scope-guard/delete',     'ScopeGuardController', 'delete'],

    // ── Notifications ─────────────────────────────────────────────────────────
    ['POST', '/notifications/read',     'NotificationController', 'read'],
    ['POST', '/notifications/read-all', 'NotificationController', 'readAll'],

    // ── Invoices ──────────────────────────────────────────────────────────────
    ['GET',  '/invoices',                'InvoiceController', 'index'],
    ['GET',  '/invoices/create',         'InvoiceController', 'create'],
    ['POST', '/invoices/create',         'InvoiceController', 'store'],
    ['GET',  '/invoices/view',           'InvoiceController', 'view'],
    ['GET',  '/invoices/view/{id}',      'InvoiceController', 'view'],
    ['GET',  '/invoices/edit',           'InvoiceController', 'edit'],
    ['GET',  '/invoices/edit/{id}',      'InvoiceController', 'edit'],
    ['POST', '/invoices/edit',           'InvoiceController', 'update'],
    ['POST', '/invoices/delete',         'InvoiceController', 'delete'],
    ['POST', '/invoices/payment',        'InvoiceController', 'recordPayment'],
    ['POST', '/invoices/payment/delete', 'InvoiceController', 'deletePayment'],
    ['POST', '/invoices/remind',         'InvoiceController', 'remind'],
    // Client payment updates (bKash / Nagad / Rocket): client reports, freelancer confirms or rejects
    ['POST', '/invoices/payment-update',          'InvoiceController', 'submitPaymentUpdate'],
    ['POST', '/invoices/payment-update/cancel',   'InvoiceController', 'cancelPaymentUpdate'],
    ['POST', '/invoices/payment-update/confirm',  'InvoiceController', 'confirmPaymentUpdate'],
    ['POST', '/invoices/payment-update/reject',   'InvoiceController', 'rejectPaymentUpdate'],
    ['GET',  '/invoices/payment-update/receipt',  'InvoiceController', 'paymentReceipt'],
    // Short link used by the client profile page — keep after the fixed paths above
    ['GET',  '/invoices/{id}',           'InvoiceController', 'view'],

    // ── Files ─────────────────────────────────────────────────────────────────
    ['GET',  '/files',            'FileController', 'index'],
    ['GET',  '/files/upload',     'FileController', 'create'],
    ['POST', '/files/upload',     'FileController', 'store'],
    ['GET',  '/files/view',       'FileController', 'view'],
    ['GET',  '/files/preview',    'FileController', 'preview'],
    ['GET',  '/files/download',   'FileController', 'download'],
    ['POST', '/files/update',     'FileController', 'update'],
    ['POST', '/files/visibility', 'FileController', 'visibility'],
    ['POST', '/files/delete',     'FileController', 'delete'],

    // ── Reports ───────────────────────────────────────────────────────────────
    ['GET',  '/reports',          'ReportController', 'index'],
    ['GET',  '/reports/export',   'ReportController', 'export'],

    // ── Admin: user management ───────────────────────────────────────────────
    ['GET',  '/admin/users',        'AdminController', 'users'],
    ['POST', '/admin/users/status', 'AdminController', 'status'],
    ['POST', '/admin/users/role',   'AdminController', 'role'],

    // ── JSON API (PRD §9): session login, X-CSRF-Token header on writes ───────
    ['GET',    '/api/clients',        'ApiController', 'clients'],
    ['POST',   '/api/clients',        'ApiController', 'createClient'],
    ['GET',    '/api/projects',       'ApiController', 'projects'],
    ['GET',    '/api/tasks',          'ApiController', 'tasks'],
    ['POST',   '/api/tasks',          'ApiController', 'createTask'],
    ['PATCH',  '/api/tasks/{id}',     'ApiController', 'updateTask'],
    ['DELETE', '/api/tasks/{id}',     'ApiController', 'deleteTask'],
    ['POST',   '/api/scope-requests', 'ApiController', 'createScopeRequest'],

];
