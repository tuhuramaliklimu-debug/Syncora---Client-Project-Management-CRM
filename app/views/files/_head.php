<?php
// app/views/files/_head.php — <head> contents shared by file pages. Expects $pageTitle.
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — Syncora</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
<link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
<link rel="stylesheet" href="<?= Auth::base('assets/css/projects.css') ?>">
<link rel="stylesheet" href="<?= Auth::base('assets/css/invoices.css') ?>">
<link rel="stylesheet" href="<?= Auth::base('assets/css/files.css') ?>">
<script src="<?= Auth::base('assets/js/forms.js') ?>" defer></script>
<script src="<?= Auth::base('assets/js/files.js') ?>" defer></script>
