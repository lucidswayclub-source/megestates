<?php
// Creates (or resets) an administrator from the command line.
// Usage: php tools/create_admin.php "Name" email@example.com 'password'
declare(strict_types=1);
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/../app/bootstrap.php';
[$_, $name, $email, $pass] = array_pad($argv, 4, '');
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) {
    fwrite(STDERR, "Usage: php tools/create_admin.php \"Name\" email@example.com 'password (10+ characters)'\n");
    exit(1);
}
$hash = password_hash($pass, PASSWORD_DEFAULT);
if (one('SELECT id FROM users WHERE email = ?', [$email])) {
    q("UPDATE users SET password_hash = ?, role = 'admin', active = 1 WHERE email = ?", [$hash, $email]);
    echo "Password reset for $email\n";
} else {
    q("INSERT INTO users (name, email, password_hash, role, slug) VALUES (?, ?, ?, 'admin', ?)", [$name, $email, $hash, slugify($name)]);
    echo "Administrator $email created\n";
}
