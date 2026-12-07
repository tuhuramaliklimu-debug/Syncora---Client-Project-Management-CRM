<?php
// cli/make_admin.php — Promote an existing account to admin (and reactivate it).
// Sign-up never creates admins, so the first one is made from the command line.
//
// Run: C:\xampp\php\php.exe C:\xampp\htdocs\Syncora\cli\make_admin.php someone@example.com

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ROOT', dirname(__DIR__));
require ROOT . '/app/config/env.php';
require ROOT . '/app/config/Database.php';

$email = trim($argv[1] ?? '');
if ($email === '') {
    fwrite(STDERR, "Usage: php cli/make_admin.php <email>\n");
    exit(1);
}

$stmt = Database::connect()->prepare("UPDATE users SET role = 'admin', status = 'active' WHERE email = ?");
$stmt->execute([$email]);

$found = Database::connect()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
$found->execute([$email]);
if (!(int)$found->fetchColumn()) {
    fwrite(STDERR, "No account with email $email. Sign up first, then run this again.\n");
    exit(1);
}
echo "$email is now an active admin.\n";
