<?php
// Shared setup for every request: paths, database, session, settings and helpers.
// Runs on plain PHP 8.1+ with SQLite, so it can be uploaded to shared hosting as is.

declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('DATA_DIR', ROOT . '/data');
define('UPLOAD_DIR', ROOT . '/uploads');

// Base path when the site lives in a sub-folder (e.g. /megestates); empty at the domain root
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
define('BASE', rtrim($scriptDir === '/' ? '' : $scriptDir, '/'));

const PROPERTY_TYPES = [
    'plots' => 'Plots',
    'apartments' => 'Apartments',
    'villas' => 'Villas & independent houses',
    'commercial' => 'Commercial',
];
const COMMUNITY_TYPES = [
    'gated' => 'Gated community',
    'semi-gated' => 'Semi-gated community',
    'standalone' => 'Standalone',
];
const PROJECT_STATUS = [
    'upcoming' => 'Upcoming',
    'ongoing' => 'Now selling',
    'ready' => 'Ready to move',
    'completed' => 'Completed',
    'sold-out' => 'Sold out',
];
const LEAD_STATUS = [
    'new' => 'New',
    'contacted' => 'Contacted',
    'visit' => 'Site visit booked',
    'negotiation' => 'Negotiation',
    'won' => 'Booked',
    'lost' => 'Closed, not interested',
];
const INTERESTS = [
    'price' => 'Price & availability',
    'visit' => 'Site visit',
    'video' => 'Video call walkthrough',
    'callback' => 'Call me back',
];
// Country codes shown first in the phone field; NRIs are a large share of enquiries
const COUNTRY_CODES = [
    '+91' => 'India +91', '+971' => 'UAE +971', '+1' => 'USA / Canada +1', '+44' => 'UK +44',
    '+65' => 'Singapore +65', '+966' => 'Saudi Arabia +966', '+974' => 'Qatar +974', '+965' => 'Kuwait +965',
    '+968' => 'Oman +968', '+973' => 'Bahrain +973', '+61' => 'Australia +61', '+64' => 'New Zealand +64',
    '+49' => 'Germany +49', '+60' => 'Malaysia +60', '+other' => 'Other',
];

// ---------- Database ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0750, true);
    $fresh = !file_exists(DATA_DIR . '/site.sqlite');
    $pdo = new PDO('sqlite:' . DATA_DIR . '/site.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 4000;');
    require_once APP . '/schema.php';
    migrate($pdo);
    if ($fresh) seed($pdo);
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}
function one(string $sql, array $args = []): ?array
{
    $row = q($sql, $args)->fetch();
    return $row ?: null;
}
function all(string $sql, array $args = []): array
{
    return q($sql, $args)->fetchAll();
}

// ---------- Settings ----------
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (all('SELECT key, value FROM settings') as $r) $cache[$r['key']] = $r['value'];
    }
    return isset($cache[$key]) && $cache[$key] !== '' ? $cache[$key] : $default;
}

// ---------- Output helpers ----------
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path = '/'): string
{
    return BASE . '/' . ltrim($path, '/');
}
function abs_url(string $path = '/'): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}
// Static file URL with a version stamp so browsers pick up changes
function asset(string $path): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string) filemtime($file), -6) : '1';
    return url($path) . '?v=' . $v;
}
function redirect(string $to, int $code = 303): never
{
    header('Location: ' . (preg_match('#^https?://#', $to) ? $to : url($to)), true, $code);
    exit;
}
function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'item';
}
// 12500000 -> "₹1.25 Cr", 4500000 -> "₹45 L"
function inr(?int $n): string
{
    if (!$n) return '';
    if ($n >= 10000000) return '₹' . rtrim(rtrim(number_format($n / 10000000, 2), '0'), '.') . ' Cr';
    if ($n >= 100000) return '₹' . rtrim(rtrim(number_format($n / 100000, 2), '0'), '.') . ' L';
    return '₹' . number_format($n);
}
function price_text(array $p): string
{
    if (!empty($p['price_label'])) return $p['price_label'];
    $from = inr($p['price_from'] ? (int) $p['price_from'] : null);
    $to = inr($p['price_to'] ? (int) $p['price_to'] : null);
    if ($from && $to && $from !== $to) return "$from – $to";
    return $from ?: 'Price on request';
}
function area_text(array $p): string
{
    $unit = $p['area_unit'] ?: 'sq. yd.';
    $min = $p['area_min'] ? rtrim(rtrim(number_format((float) $p['area_min'], 2), '0'), '.') : '';
    $max = $p['area_max'] ? rtrim(rtrim(number_format((float) $p['area_max'], 2), '0'), '.') : '';
    if ($min && $max && $min !== $max) return "$min – $max $unit";
    return ($min ?: $max) ? ($min ?: $max) . " $unit" : '';
}
function lines(?string $s): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $s)), 'strlen'));
}
function json_list(?string $s): array
{
    $v = json_decode((string) $s, true);
    return is_array($v) ? $v : [];
}
function digits(string $s): string
{
    return preg_replace('/\D+/', '', $s);
}
// Numbers may be saved with or without +91; a bare 10-digit number is Indian
function e164(string $number): string
{
    $d = digits($number);
    if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
    return strlen($d) === 10 ? "91$d" : $d;
}
function tel_href(string $number): string
{
    return 'tel:+' . e164($number);
}
function wa_link(string $number, string $text = ''): string
{
    return 'https://wa.me/' . e164($number) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
function date_fmt(?string $d, string $f = 'j M Y'): string
{
    return $d ? date($f, strtotime($d)) : '';
}

// Images are stored as a base path; "-400/-800/-1600.webp" sizes sit beside it
function img_src(?string $base, int $w = 800): string
{
    if (!$base) return '';
    if (preg_match('#^https?://#', $base) || preg_match('/\.(webp|jpe?g|png|gif|svg)$/i', $base)) return url($base);
    return url("$base-$w.webp");
}
function img_srcset(?string $base): string
{
    if (!$base || preg_match('/\.(webp|jpe?g|png|gif|svg)$/i', $base) || preg_match('#^https?://#', $base)) return '';
    return implode(', ', array_map(fn ($w) => url("$base-$w.webp") . " {$w}w", [400, 800, 1600]));
}

// ---------- Views ----------
function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $name . '.php';
    return ob_get_clean();
}
function render(string $name, array $vars = [], string $layout = 'layout'): never
{
    $vars['content'] = view($name, $vars);
    echo view($layout, $vars);
    exit;
}
function not_found(): never
{
    http_response_code(404);
    render('404', ['title' => 'Page not found', 'noindex' => true]);
}

// ---------- Session, CSRF, flash ----------
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('meg_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => BASE . '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}
function check_csrf(): void
{
    start_session();
    $sent = (string) ($_POST['_csrf'] ?? '');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(419);
        exit('This form expired. Please go back, refresh the page and try again.');
    }
}
function flash(?string $msg = null, string $type = 'ok'): ?array
{
    start_session();
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- Auth ----------
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    start_session();
    $user = !empty($_SESSION['uid']) ? one('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]) : null;
    return $user;
}
function require_login(?string $role = null): array
{
    $u = current_user();
    if (!$u) redirect('/admin/login?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/admin'));
    if ($role === 'admin' && $u['role'] !== 'admin') {
        http_response_code(403);
        exit('Only administrators can open this page.');
    }
    return $u;
}
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}
// Simple per-IP throttle backed by the database (logins and lead forms)
function too_many(string $bucket, int $max, int $seconds): bool
{
    $since = date('Y-m-d H:i:s', time() - $seconds);
    q('DELETE FROM throttle WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $n = (int) one('SELECT COUNT(*) n FROM throttle WHERE bucket = ? AND ip = ? AND created_at >= ?', [$bucket, client_ip(), $since])['n'];
    return $n >= $max;
}
function hit(string $bucket): void
{
    q('INSERT INTO throttle (bucket, ip, created_at) VALUES (?, ?, ?)', [$bucket, client_ip(), date('Y-m-d H:i:s')]);
}
