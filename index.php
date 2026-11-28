<?php
// Front controller: every page request that isn't a real file comes here.

declare(strict_types=1);

// PHP's built-in dev server: serve real files directly, but never the private folders
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('#^/(app|data|tools|video|brief|archive)(/|$)#', $path)) { http_response_code(403); exit('Forbidden'); }
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file) && !str_ends_with($path, '.php')) return false;
}

require __DIR__ . '/app/bootstrap.php';
require APP . '/lib.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(BASE)), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require APP . '/admin.php';
} else {
    require APP . '/public.php';
}
route_request($path, $method);
