<?php
// Admin dashboard for the MegEstates team: leads, properties, blog, team, settings.
// Editors manage leads, properties and posts; administrators also manage the
// team and site settings.

declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function route_request(string $path, string $method): void
{
    start_session();
    $post = $method === 'POST';
    if ($post) check_csrf();
    $p = substr($path, strlen('/admin')) ?: '/';

    $hasUsers = (int) one('SELECT COUNT(*) n FROM users')['n'] > 0;
    if (!$hasUsers && $p !== '/setup') redirect('/admin/setup');

    match (true) {
        $p === '/setup' => admin_setup($post, $hasUsers),
        $p === '/login' => admin_login($post),
        $p === '/logout' && $post => admin_logout(),
        $p === '/' => admin_dashboard(),
        $p === '/leads' => admin_leads(),
        $p === '/leads/export' => admin_leads_export(),
        (bool) preg_match('#^/leads/(\d+)$#', $p, $m) => admin_lead((int) $m[1], $post),
        $p === '/properties' => admin_properties(),
        $p === '/properties/new' => admin_property_edit(null, $post),
        (bool) preg_match('#^/properties/(\d+)$#', $p, $m) => admin_property_edit((int) $m[1], $post),
        (bool) preg_match('#^/properties/(\d+)/delete$#', $p, $m) && $post => admin_property_delete((int) $m[1]),
        $p === '/posts' => admin_posts(),
        $p === '/posts/new' => admin_post_edit(null, $post),
        (bool) preg_match('#^/posts/(\d+)$#', $p, $m) => admin_post_edit((int) $m[1], $post),
        (bool) preg_match('#^/posts/(\d+)/delete$#', $p, $m) && $post => admin_post_delete((int) $m[1]),
        $p === '/team' => admin_team(),
        $p === '/team/new' => admin_user_edit(null, $post),
        (bool) preg_match('#^/team/(\d+)$#', $p, $m) => admin_user_edit((int) $m[1], $post),
        $p === '/settings' => admin_settings($post),
        $p === '/account' => admin_account($post),
        default => not_found(),
    };
}

function admin_render(string $view, array $vars = []): never
{
    $vars['me'] = current_user();
    $vars['new_leads'] = (int) one("SELECT COUNT(*) n FROM leads WHERE status = 'new'")['n'];
    render('admin/' . $view, $vars, 'admin/layout');
}
function post_str(string $k, int $max = 500): string
{
    return trim(mb_substr((string) ($_POST[$k] ?? ''), 0, $max));
}
function post_num(string $k): ?float
{
    $v = str_replace([',', ' '], '', (string) ($_POST[$k] ?? ''));
    return is_numeric($v) ? (float) $v : null;
}
function unique_slug(string $table, string $slug, ?int $id): string
{
    $base = slugify($slug);
    $try = $base;
    for ($i = 2; one("SELECT id FROM $table WHERE slug = ? AND id != ?", [$try, $id ?? 0]); $i++) $try = "$base-$i";
    return $try;
}

// ---------- Auth ----------
function admin_setup(bool $post, bool $hasUsers): never
{
    if ($hasUsers) redirect('/admin/login');
    $error = null;
    if ($post) {
        $name = post_str('name', 80);
        $email = post_str('email', 120);
        $pass = (string) ($_POST['password'] ?? '');
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter your name and a valid e-mail.';
        elseif (strlen($pass) < 10) $error = 'Use a password of at least 10 characters.';
        else {
            q('INSERT INTO users (name, email, password_hash, role, slug) VALUES (?, ?, ?, ?, ?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin', unique_slug('users', $name, null)]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) db()->lastInsertId();
            flash('Welcome! Add your phone and WhatsApp number in Settings so they show on the site.');
            redirect('/admin/settings');
        }
    }
    render('admin/setup', ['title' => 'Set up the admin', 'error' => $error], 'admin/bare');
}

function admin_login(bool $post): never
{
    if (current_user()) redirect('/admin');
    $error = null;
    if ($post) {
        if (too_many('login', 8, 900)) {
            $error = 'Too many attempts. Please wait 15 minutes and try again.';
        } else {
            $u = one('SELECT * FROM users WHERE email = ? AND active = 1', [post_str('email', 120)]);
            if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $u['id'];
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $u['id']]);
                }
                $next = (string) ($_GET['next'] ?? '');
                redirect(preg_match('#^' . preg_quote(BASE, '#') . '/admin(/|$)#', $next) ? substr($next, strlen(BASE)) : '/admin');
            }
            hit('login');
            $error = 'That e-mail and password do not match.';
        }
    }
    render('admin/login', ['title' => 'Sign in', 'error' => $error], 'admin/bare');
}

function admin_logout(): never
{
    $_SESSION = [];
    session_destroy();
    redirect('/admin/login');
}

// ---------- Dashboard ----------
function admin_dashboard(): never
{
    require_login();
    $today = date('Y-m-d');
    $week = date('Y-m-d', strtotime('-6 days'));
    $stats = [
        'today' => (int) one('SELECT COUNT(*) n FROM leads WHERE created_at >= ?', [$today])['n'],
        'week' => (int) one('SELECT COUNT(*) n FROM leads WHERE created_at >= ?', [$week])['n'],
        'new' => (int) one("SELECT COUNT(*) n FROM leads WHERE status = 'new'")['n'],
        'nri' => (int) one('SELECT COUNT(*) n FROM leads WHERE is_nri = 1 AND created_at >= ?', [date('Y-m-d', strtotime('-29 days'))])['n'],
        'properties' => (int) one('SELECT COUNT(*) n FROM properties WHERE published = 1')['n'],
        'posts' => (int) one('SELECT COUNT(*) n FROM posts WHERE published = 1')['n'],
    ];
    $byProperty = all("SELECT COALESCE(p.title, 'General enquiry') title, COUNT(*) n FROM leads l LEFT JOIN properties p ON p.id = l.property_id WHERE l.created_at >= ? GROUP BY l.property_id ORDER BY n DESC LIMIT 8", [date('Y-m-d', strtotime('-29 days'))]);
    $bySource = all("SELECT CASE WHEN gclid != '' THEN 'Google Ads' WHEN fbclid != '' OR utm_source IN ('facebook','fb','instagram','ig','meta') THEN 'Meta ads' WHEN utm_source != '' THEN utm_source ELSE 'Direct / organic' END src, COUNT(*) n FROM leads WHERE created_at >= ? GROUP BY src ORDER BY n DESC", [date('Y-m-d', strtotime('-29 days'))]);
    $recent = all('SELECT l.*, p.title property FROM leads l LEFT JOIN properties p ON p.id = l.property_id ORDER BY l.id DESC LIMIT 8');
    admin_render('dashboard', ['title' => 'Dashboard', 'stats' => $stats, 'byProperty' => $byProperty, 'bySource' => $bySource, 'recent' => $recent]);
}

// ---------- Leads ----------
function lead_filters(): array
{
    $where = ['1 = 1'];
    $args = [];
    $f = ['status' => (string) ($_GET['status'] ?? ''), 'property' => (string) ($_GET['property'] ?? ''), 'q' => trim((string) ($_GET['q'] ?? '')),
        'from' => (string) ($_GET['from'] ?? ''), 'to' => (string) ($_GET['to'] ?? ''), 'nri' => (string) ($_GET['nri'] ?? '')];
    if (isset(LEAD_STATUS[$f['status']])) { $where[] = 'l.status = ?'; $args[] = $f['status']; }
    if ($f['property'] === 'none') $where[] = 'l.property_id IS NULL';
    elseif (ctype_digit($f['property'])) { $where[] = 'l.property_id = ?'; $args[] = (int) $f['property']; }
    if ($f['q'] !== '') { $where[] = '(l.name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)'; array_push($args, "%{$f['q']}%", '%' . digits($f['q']) . '%', "%{$f['q']}%"); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) { $where[] = 'l.created_at >= ?'; $args[] = $f['from']; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to'])) { $where[] = 'l.created_at < ?'; $args[] = date('Y-m-d', strtotime($f['to'] . ' +1 day')); }
    if ($f['nri'] === '1') $where[] = 'l.is_nri = 1';
    return [$f, implode(' AND ', $where), $args];
}

function admin_leads(): never
{
    require_login();
    [$f, $where, $args] = lead_filters();
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $total = (int) one("SELECT COUNT(*) n FROM leads l WHERE $where", $args)['n'];
    $leads = all("SELECT l.*, p.title property, u.name agent FROM leads l LEFT JOIN properties p ON p.id = l.property_id LEFT JOIN users u ON u.id = l.agent_id WHERE $where ORDER BY l.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $args);
    admin_render('leads', ['title' => 'Leads', 'leads' => $leads, 'f' => $f, 'total' => $total, 'page' => $page,
        'properties' => all('SELECT id, title FROM properties ORDER BY title')]);
}

function admin_leads_export(): never
{
    require_login();
    [, $where, $args] = lead_filters();
    $rows = all("SELECT l.*, p.title property, u.name agent FROM leads l LEFT JOIN properties p ON p.id = l.property_id LEFT JOIN users u ON u.id = l.agent_id WHERE $where ORDER BY l.id DESC", $args);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="megestates-leads-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = ['id', 'created_at', 'name', 'country_code', 'phone', 'email', 'property', 'interest', 'is_nri', 'message', 'status', 'agent', 'notes',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'referrer', 'page', 'form'];
    fputcsv($out, $cols);
    foreach ($rows as $r) {
        // Cells starting with = + - @ are prefixed so spreadsheets don't run them as formulas
        fputcsv($out, array_map(fn ($c) => preg_match('/^[=+\-@\t\r]/', (string) $r[$c]) ? "'" . $r[$c] : $r[$c], $cols));
    }
    exit;
}

function admin_lead(int $id, bool $post): never
{
    require_login();
    $lead = one('SELECT l.*, p.title property, p.slug property_slug FROM leads l LEFT JOIN properties p ON p.id = l.property_id WHERE l.id = ?', [$id]);
    if (!$lead) not_found();
    if ($post) {
        $status = isset(LEAD_STATUS[$_POST['status'] ?? '']) ? $_POST['status'] : $lead['status'];
        $agent = ctype_digit((string) ($_POST['agent_id'] ?? '')) ? (int) $_POST['agent_id'] : null;
        q('UPDATE leads SET status = ?, notes = ?, agent_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$status, post_str('notes', 5000), $agent ?: null, $id]);
        flash('Lead updated.');
        redirect("/admin/leads/$id");
    }
    admin_render('lead', ['title' => 'Lead: ' . $lead['name'], 'lead' => $lead, 'team' => all('SELECT id, name FROM users WHERE active = 1 ORDER BY name')]);
}

// ---------- Properties ----------
function admin_properties(): never
{
    require_login();
    $rows = all('SELECT p.*, (SELECT COUNT(*) FROM leads l WHERE l.property_id = p.id) leads, (SELECT COUNT(*) FROM property_images i WHERE i.property_id = p.id) photos FROM properties p ORDER BY p.published DESC, p.sort, p.id DESC');
    admin_render('properties', ['title' => 'Properties', 'rows' => $rows]);
}

function lines_to_pairs(string $text): array
{
    $out = [];
    foreach (lines($text) as $line) {
        [$k, $v] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '');
        if ($k !== '' && $v !== '') $out[] = ['label' => $k, 'value' => $v];
    }
    return $out;
}
function text_to_faqs(string $text): array
{
    $out = [];
    foreach (preg_split('/\R\s*\R/', trim($text)) as $block) {
        if (preg_match('/^\s*Q:\s*(.+?)\R\s*A:\s*(.+)$/s', $block, $m)) $out[] = ['q' => trim($m[1]), 'a' => trim(preg_replace('/\s+/', ' ', $m[2]))];
    }
    return $out;
}

function admin_property_edit(?int $id, bool $post): never
{
    $me = require_login();
    $p = $id ? one('SELECT * FROM properties WHERE id = ?', [$id]) : null;
    if ($id && !$p) not_found();
    $errors = [];
    if ($post) {
        $data = [
            'title' => post_str('title', 120),
            'developer' => post_str('developer', 80) ?: 'MegEstates',
            'type' => isset(PROPERTY_TYPES[$_POST['type'] ?? '']) ? $_POST['type'] : 'plots',
            'community' => isset(COMMUNITY_TYPES[$_POST['community'] ?? '']) ? $_POST['community'] : '',
            'project_status' => isset(PROJECT_STATUS[$_POST['project_status'] ?? '']) ? $_POST['project_status'] : 'ongoing',
            'published' => !empty($_POST['published']) ? 1 : 0,
            'featured' => !empty($_POST['featured']) ? 1 : 0,
            'sort' => (int) post_num('sort'),
            'ref_no' => post_str('ref_no', 60),
            'tagline' => post_str('tagline', 200),
            'location' => post_str('location', 200),
            'city' => post_str('city', 80),
            'state' => post_str('state', 80) ?: 'Andhra Pradesh',
            'lat' => post_num('lat'), 'lng' => post_num('lng'),
            'price_from' => post_num('price_from') ? (int) post_num('price_from') : null,
            'price_to' => post_num('price_to') ? (int) post_num('price_to') : null,
            'price_label' => post_str('price_label', 80),
            'price_note' => post_str('price_note', 1000),
            'area_min' => post_num('area_min'), 'area_max' => post_num('area_max'),
            'area_unit' => in_array($_POST['area_unit'] ?? '', ['sq. yd.', 'sq. ft.', 'sq. m', 'acres', 'cents'], true) ? $_POST['area_unit'] : 'sq. yd.',
            'units_total' => post_num('units_total') ? (int) post_num('units_total') : null,
            'approvals' => post_str('approvals', 200),
            'summary' => post_str('summary', 600),
            'description' => post_str('description', 20000),
            'highlights' => post_str('highlights', 4000),
            'amenities' => post_str('amenities', 4000),
            'attributes' => json_encode(lines_to_pairs(post_str('attributes', 4000)), JSON_UNESCAPED_UNICODE),
            'faqs' => json_encode(text_to_faqs(post_str('faqs', 12000)), JSON_UNESCAPED_UNICODE),
            'video_url' => filter_var(post_str('video_url', 300), FILTER_VALIDATE_URL) ?: '',
            'tour_url' => post_str('tour_url', 300),
            'brochure_url' => post_str('brochure_url', 300),
            'image_note' => post_str('image_note', 300),
            'seo_title' => post_str('seo_title', 120),
            'seo_description' => post_str('seo_description', 320),
        ];
        if (mb_strlen($data['title']) < 2) $errors[] = 'Add the property name.';
        $data['slug'] = unique_slug('properties', post_str('slug', 120) ?: $data['title'] . ' ' . $data['city'], $id);

        // New photos, the cover and the layout plan
        $uploadErr = null;
        foreach (['cover' => 'cover_image', 'layout' => 'layout_image'] as $field => $col) {
            if (!empty($_FILES[$field]['name'])) {
                $path = save_upload($_FILES[$field], 'properties/' . $data['slug'], $uploadErr);
                if ($path) { if ($p) delete_upload($p[$col]); $data[$col] = $path; } else $errors[] = ucfirst($field) . ': ' . $uploadErr;
            }
        }
        if (!$errors) {
            if ($p) {
                $sets = implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($data)));
                q("UPDATE properties SET $sets, updated_at = CURRENT_TIMESTAMP WHERE id = :id", $data + ['id' => $id]);
            } else {
                $cols = array_keys($data);
                q('INSERT INTO properties (' . implode(',', $cols) . ') VALUES (:' . implode(', :', $cols) . ')', $data);
                $id = (int) db()->lastInsertId();
            }
            // Gallery: captions, order and removals for existing photos, then new uploads
            foreach ((array) ($_POST['img'] ?? []) as $imgId => $row) {
                $img = one('SELECT * FROM property_images WHERE id = ? AND property_id = ?', [(int) $imgId, $id]);
                if (!$img) continue;
                if (!empty($row['delete'])) { delete_upload($img['path']); q('DELETE FROM property_images WHERE id = ?', [$img['id']]); continue; }
                q('UPDATE property_images SET caption = ?, sort = ? WHERE id = ?', [mb_substr(trim((string) ($row['caption'] ?? '')), 0, 160), (int) ($row['sort'] ?? 0), $img['id']]);
            }
            if (!empty($_FILES['photos']['name'][0])) {
                $next = (int) (one('SELECT MAX(sort) m FROM property_images WHERE property_id = ?', [$id])['m'] ?? 0);
                foreach ($_FILES['photos']['name'] as $i => $name) {
                    $file = ['name' => $name, 'tmp_name' => $_FILES['photos']['tmp_name'][$i], 'error' => $_FILES['photos']['error'][$i], 'size' => $_FILES['photos']['size'][$i]];
                    $path = save_upload($file, 'properties/' . $data['slug'], $uploadErr);
                    if ($path) q('INSERT INTO property_images (property_id, path, caption, sort) VALUES (?, ?, ?, ?)', [$id, $path, '', ++$next]);
                    else $errors[] = "$name: $uploadErr";
                }
            }
            // The first gallery photo becomes the cover if none was set
            $cover = one('SELECT cover_image FROM properties WHERE id = ?', [$id])['cover_image'];
            if (!$cover && ($first = one('SELECT path FROM property_images WHERE property_id = ? ORDER BY sort, id LIMIT 1', [$id]))) {
                q('UPDATE properties SET cover_image = ? WHERE id = ?', [$first['path'], $id]);
            }
            q('DELETE FROM property_agents WHERE property_id = ?', [$id]);
            foreach (array_values((array) ($_POST['agents'] ?? [])) as $i => $uid) {
                if (ctype_digit((string) $uid)) q('INSERT OR IGNORE INTO property_agents (property_id, user_id, sort) VALUES (?, ?, ?)', [$id, (int) $uid, $i]);
            }
            flash($errors ? 'Saved, but some photos could not be added: ' . implode(' ', $errors) : 'Property saved.', $errors ? 'err' : 'ok');
            redirect("/admin/properties/$id");
        }
        $p = array_merge($p ?? [], $data, ['attributes_text' => post_str('attributes', 4000), 'faqs_text' => post_str('faqs', 12000)]);
    }
    $images = $id ? all('SELECT * FROM property_images WHERE property_id = ? ORDER BY sort, id', [$id]) : [];
    $agents = $id ? array_column(all('SELECT user_id FROM property_agents WHERE property_id = ?', [$id]), 'user_id') : [];
    admin_render('property_form', ['title' => $p ? 'Edit ' . ($p['title'] ?? 'property') : 'New property', 'p' => $p, 'id' => $id, 'images' => $images,
        'agents' => $agents, 'team' => all('SELECT id, name, title FROM users WHERE active = 1 ORDER BY name'), 'errors' => $errors]);
}

function admin_property_delete(int $id): never
{
    require_login('admin');
    $p = one('SELECT * FROM properties WHERE id = ?', [$id]);
    if ($p) {
        foreach (all('SELECT path FROM property_images WHERE property_id = ?', [$id]) as $img) delete_upload($img['path']);
        delete_upload($p['cover_image']);
        delete_upload($p['layout_image']);
        q('DELETE FROM properties WHERE id = ?', [$id]);
        flash('Property deleted. Its leads are kept.');
    }
    redirect('/admin/properties');
}

// ---------- Posts ----------
function admin_posts(): never
{
    require_login();
    admin_render('posts', ['title' => 'Blog', 'rows' => all('SELECT p.*, u.name author FROM posts p LEFT JOIN users u ON u.id = p.author_id ORDER BY p.published, COALESCE(p.published_at, p.created_at) DESC')]);
}

function admin_post_edit(?int $id, bool $post): never
{
    $me = require_login();
    $row = $id ? one('SELECT * FROM posts WHERE id = ?', [$id]) : null;
    if ($id && !$row) not_found();
    $errors = [];
    if ($post) {
        $publish = !empty($_POST['published']) ? 1 : 0;
        $data = [
            'title' => post_str('title', 160),
            'excerpt' => post_str('excerpt', 400),
            'body' => post_str('body', 60000),
            'keywords' => post_str('keywords', 300),
            'seo_title' => post_str('seo_title', 120),
            'seo_description' => post_str('seo_description', 320),
            'published' => $publish,
            'published_at' => $publish ? ($row['published_at'] ?? null ?: date('Y-m-d H:i:s')) : ($row['published_at'] ?? null),
        ];
        if (mb_strlen($data['title']) < 3) $errors[] = 'Add a title.';
        $data['slug'] = unique_slug('posts', post_str('slug', 160) ?: $data['title'], $id);
        if (!empty($_FILES['cover']['name'])) {
            $err = null;
            $path = save_upload($_FILES['cover'], 'blog', $err);
            if ($path) { if ($row) delete_upload($row['cover_image']); $data['cover_image'] = $path; } else $errors[] = 'Cover: ' . $err;
        }
        if (!$errors) {
            if ($row) {
                $sets = implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($data)));
                q("UPDATE posts SET $sets, updated_at = CURRENT_TIMESTAMP WHERE id = :id", $data + ['id' => $id]);
            } else {
                $data['author_id'] = $me['id'];
                $cols = array_keys($data);
                q('INSERT INTO posts (' . implode(',', $cols) . ') VALUES (:' . implode(', :', $cols) . ')', $data);
                $id = (int) db()->lastInsertId();
            }
            flash($publish ? 'Article saved and published.' : 'Draft saved.');
            redirect("/admin/posts/$id");
        }
        $row = array_merge($row ?? [], $data);
    }
    admin_render('post_form', ['title' => $row ? 'Edit article' : 'New article', 'row' => $row, 'id' => $id, 'errors' => $errors]);
}

function admin_post_delete(int $id): never
{
    require_login();
    $row = one('SELECT * FROM posts WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['cover_image']);
        q('DELETE FROM posts WHERE id = ?', [$id]);
        flash('Article deleted.');
    }
    redirect('/admin/posts');
}

// ---------- Team ----------
function admin_team(): never
{
    require_login('admin');
    admin_render('team', ['title' => 'Team', 'rows' => all('SELECT u.*, (SELECT COUNT(*) FROM leads l WHERE l.agent_id = u.id) leads FROM users u ORDER BY u.active DESC, u.name')]);
}

function admin_user_edit(?int $id, bool $post): never
{
    $me = require_login('admin');
    $u = $id ? one('SELECT * FROM users WHERE id = ?', [$id]) : null;
    if ($id && !$u) not_found();
    $errors = [];
    if ($post) {
        $data = [
            'name' => post_str('name', 80),
            'email' => post_str('email', 120),
            'title' => post_str('title_text', 80),
            'phone' => post_str('phone', 30),
            'whatsapp' => post_str('whatsapp', 30),
            'role' => ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor',
            'active' => !empty($_POST['active']) ? 1 : 0,
        ];
        if ($u && (int) $u['id'] === (int) $me['id']) { $data['role'] = 'admin'; $data['active'] = 1; }
        $pass = (string) ($_POST['password'] ?? '');
        if (mb_strlen($data['name']) < 2) $errors[] = 'Add a name.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Add a valid e-mail.';
        elseif (one('SELECT id FROM users WHERE email = ? AND id != ?', [$data['email'], $id ?? 0])) $errors[] = 'Someone already uses that e-mail.';
        if (!$u && strlen($pass) < 10) $errors[] = 'Set a password of at least 10 characters.';
        if ($u && $pass !== '' && strlen($pass) < 10) $errors[] = 'New passwords need at least 10 characters.';
        if (!$errors) {
            $data['slug'] = unique_slug('users', post_str('slug', 80) ?: $data['name'], $id);
            if ($pass !== '') $data['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
            if ($u) {
                $sets = implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($data)));
                q("UPDATE users SET $sets WHERE id = :id", $data + ['id' => $id]);
            } else {
                $cols = array_keys($data);
                q('INSERT INTO users (' . implode(',', $cols) . ') VALUES (:' . implode(', :', $cols) . ')', $data);
            }
            flash('Team member saved.');
            redirect('/admin/team');
        }
        $u = array_merge($u ?? [], $data);
    }
    admin_render('user_form', ['title' => $u ? 'Edit team member' : 'Add team member', 'u' => $u, 'id' => $id, 'errors' => $errors, 'isMe' => $u && (int) ($u['id'] ?? 0) === (int) $me['id']]);
}

// ---------- Settings ----------
const SETTING_FIELDS = [
    'Contact shown on the site' => [
        'phone' => ['Phone number', 'With country code, e.g. +91 98765 43210. Shown on the Call buttons.'],
        'whatsapp' => ['WhatsApp number', 'Leave empty to use the phone number.'],
        'email' => ['Public e-mail', ''],
        'office_address' => ['Office address', 'Shown in the footer and on the contact page.', 'textarea'],
    ],
    'Lead notifications' => [
        'lead_emails' => ['Send new leads to', 'One or more e-mails, separated by commas. Leads are always saved in the dashboard too.'],
        'mail_from' => ['Send from', 'An address on your own domain, e.g. leads@yourdomain.com, so mail is not marked as spam.'],
    ],
    'Ad tracking' => [
        'meta_pixel_id' => ['Meta Pixel ID', 'Numbers only, from Meta Events Manager. Fires PageView, Contact and Lead.'],
        'ga4_id' => ['Google Analytics 4 ID', 'Starts with G-'],
        'google_ads_id' => ['Google Ads tag ID', 'Starts with AW-'],
        'google_ads_label' => ['Google Ads lead conversion label', 'From the conversion action you create for leads.'],
    ],
    'Brand' => [
        'tagline' => ['Footer tagline', ''],
    ],
];

function admin_settings(bool $post): never
{
    require_login('admin');
    if ($post) {
        foreach (SETTING_FIELDS as $group) foreach ($group as $key => $_) {
            q('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)', [$key, post_str($key, 1000)]);
        }
        flash('Settings saved.');
        redirect('/admin/settings');
    }
    admin_render('settings', ['title' => 'Settings', 'groups' => SETTING_FIELDS]);
}

function admin_account(bool $post): never
{
    $me = require_login();
    $error = null;
    if ($post) {
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $me['password_hash'])) $error = 'Your current password is not right.';
        elseif (strlen($new) < 10) $error = 'Use at least 10 characters.';
        elseif ($new !== ($_POST['confirm_password'] ?? '')) $error = 'The two new passwords do not match.';
        else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('Password changed.');
            redirect('/admin/account');
        }
    }
    admin_render('account', ['title' => 'My account', 'error' => $error]);
}
