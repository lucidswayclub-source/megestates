<?php
// Markdown for blog posts and descriptions, image uploads, and lead e-mails.

declare(strict_types=1);

// ---------- Markdown ----------
// A small, safe subset: headings, bold, italic, links, images, lists, quotes,
// rules and paragraphs. Everything is escaped first, so raw HTML never renders.
function md_inline(string $s): string
{
    $s = h($s);
    $safe = fn ($u) => preg_match('#^(https?://|/|\#|mailto:|tel:|uploads/)#i', html_entity_decode($u)) ? $u : '#';
    $s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', fn ($m) => '<img src="' . (str_starts_with($m[2], 'uploads/') ? url($m[2]) : $safe($m[2])) . '" alt="' . $m[1] . '" loading="lazy">', $s);
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) use ($safe) {
        $href = $safe($m[2]);
        $ext = preg_match('#^https?://#i', $href) ? ' target="_blank" rel="noopener"' : '';
        return '<a href="' . $href . '"' . $ext . '>' . $m[1] . '</a>';
    }, $s);
    $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s', '<em>$1</em>', $s);
    return $s;
}

function markdown(?string $text): string
{
    $out = [];
    $para = [];
    $list = null;
    $items = [];
    $flushPara = function () use (&$para, &$out) {
        if ($para) { $out[] = '<p>' . md_inline(implode(' ', $para)) . '</p>'; $para = []; }
    };
    $flushList = function () use (&$list, &$items, &$out) {
        if ($list) {
            $out[] = "<$list>" . implode('', array_map(fn ($i) => '<li>' . md_inline($i) . '</li>', $items)) . "</$list>";
            $list = null; $items = [];
        }
    };
    foreach (preg_split('/\R/', (string) $text) as $line) {
        $t = trim($line);
        if ($t === '') { $flushPara(); $flushList(); continue; }
        if (preg_match('/^(#{2,4})\s+(.*)$/', $t, $m)) {
            $flushPara(); $flushList();
            $lvl = strlen($m[1]);
            $id = slugify($m[2]);
            $out[] = "<h$lvl id=\"$id\">" . md_inline($m[2]) . "</h$lvl>";
        } elseif (preg_match('/^[-*]\s+(.*)$/', $t, $m) || preg_match('/^\d+[.)]\s+(.*)$/', $t, $n)) {
            $flushPara();
            $type = isset($m[1]) && preg_match('/^[-*]\s/', $t) ? 'ul' : 'ol';
            if ($list && $list !== $type) $flushList();
            $list = $type;
            $items[] = $m[1] ?? $n[1];
        } elseif (preg_match('/^>\s?(.*)$/', $t, $m)) {
            $flushPara(); $flushList();
            $out[] = '<blockquote>' . md_inline($m[1]) . '</blockquote>';
        } elseif (preg_match('/^(-{3,}|\*{3,})$/', $t)) {
            $flushPara(); $flushList();
            $out[] = '<hr>';
        } else {
            $flushList();
            $para[] = $t;
        }
    }
    $flushPara(); $flushList();
    return implode("\n", $out);
}

// ---------- Image uploads ----------
// Re-encodes every upload (which strips anything hidden in the file) and saves
// 400/800/1600 px WebP sizes. Returns the base path, or null with an error.
function save_upload(array $file, string $folder, ?string &$error = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = ($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? 'The image is larger than the server allows.' : 'The upload did not complete.';
        return null;
    }
    if ($file['size'] > 15 * 1024 * 1024) { $error = 'Images must be under 15 MB.'; return null; }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($types[$info[2]]) || !function_exists($types[$info[2]])) { $error = 'Please upload a JPG, PNG or WebP image.'; return null; }
    if ($info[0] * $info[1] > 40000000) { $error = 'That image is too large in pixels.'; return null; }
    @ini_set('memory_limit', '512M');
    $src = @$types[$info[2]]($file['tmp_name']);
    if (!$src) { $error = 'The image could not be read.'; return null; }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $rot = ['3' => 180, '6' => -90, '8' => 90][(string) ($exif['Orientation'] ?? '')] ?? 0;
        if ($rot) $src = imagerotate($src, $rot, 0);
    }
    $folder = trim(preg_replace('/[^a-z0-9\/-]/', '', strtolower($folder)), '/');
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(5));
    $w = imagesx($src);
    $hgt = imagesy($src);
    foreach ([400, 800, 1600] as $size) {
        $tw = min($size, $w);
        $th = (int) round($hgt * $tw / $w);
        $dst = imagecreatetruecolor($tw, $th);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $hgt);
        imagewebp($dst, "$dir/$name-$size.webp", 80);
        imagedestroy($dst);
    }
    imagedestroy($src);
    return "uploads/$folder/$name";
}

function delete_upload(?string $base): void
{
    if (!$base || !str_starts_with($base, 'uploads/') || str_starts_with($base, 'uploads/seed/')) return;
    foreach ([400, 800, 1600] as $size) {
        $f = ROOT . "/$base-$size.webp";
        if (is_file($f)) @unlink($f);
    }
}

// ---------- Lead notification ----------
function notify_lead(array $lead, ?array $property, ?array $agent): void
{
    $to = array_filter(array_map('trim', explode(',', setting('lead_emails', setting('email')))));
    if ($agent && !empty($agent['email'])) $to[] = $agent['email'];
    $to = array_unique(array_filter($to, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    if (!$to) return;
    $from = setting('mail_from', 'no-reply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
    $subject = 'New enquiry: ' . ($property['title'] ?? 'General') . ' – ' . $lead['name'];
    $rows = [
        'Name' => $lead['name'],
        'Phone' => $lead['country_code'] . ' ' . $lead['phone'],
        'E-mail' => $lead['email'],
        'Property' => $property['title'] ?? 'General enquiry',
        'Interested in' => INTERESTS[$lead['interest']] ?? $lead['interest'],
        'Lives abroad' => $lead['is_nri'] ? 'Yes' : 'No',
        'Message' => $lead['message'],
        'Source' => trim($lead['utm_source'] . ' / ' . $lead['utm_medium'] . ' / ' . $lead['utm_campaign'], ' /'),
        'Page' => $lead['page'],
    ];
    $body = '';
    foreach ($rows as $k => $v) if ($v !== '' && $v !== null) $body .= "$k: $v\n";
    $body .= "\nOpen the lead: " . abs_url('/admin/leads/' . $lead['id']) . "\n";
    $headers = "From: MegEstates <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    if (!empty($lead['email'])) $headers .= 'Reply-To: ' . str_replace(["\r", "\n"], '', $lead['email']) . "\r\n";
    @mail(implode(',', $to), '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}
