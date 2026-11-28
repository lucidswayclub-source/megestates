<?php
// Public pages: home, listings, property landing pages, blog, NRI, contact,
// the enquiry form handler and the thank-you page that records conversions.

declare(strict_types=1);

// Category pages with their own URL, heading and search snippet (for SEO and ads)
const CATEGORIES = [
    'plots' => ['filter' => ['type' => 'plots'], 'h1' => 'Plots for sale in Andhra Pradesh', 'title' => 'Plots for Sale in Andhra Pradesh | Open & Gated Plots | MegEstates', 'desc' => 'Residential plots in approved layouts around Visakhapatnam and across Andhra Pradesh. See layout plans and enquire for prices.'],
    'apartments' => ['filter' => ['type' => 'apartments'], 'h1' => 'Apartments in Andhra Pradesh', 'title' => 'Apartments for Sale in Andhra Pradesh | MegEstates', 'desc' => 'Apartment projects in Guntur, Bhimavaram, Kakinada and more, handled by the MegEstates team.'],
    'villas' => ['filter' => ['type' => 'villas'], 'h1' => 'Villas and independent houses', 'title' => 'Villas & Independent Houses in Andhra Pradesh | MegEstates', 'desc' => 'Villas and independent houses from MegEstates.'],
    'gated-communities' => ['filter' => ['community' => 'gated'], 'h1' => 'Gated communities', 'title' => 'Gated Community Plots & Homes in Andhra Pradesh | MegEstates', 'desc' => 'Plots and homes inside gated communities with compound walls and shared amenities.'],
    'semi-gated-communities' => ['filter' => ['community' => 'semi-gated'], 'h1' => 'Semi-gated communities', 'title' => 'Semi-Gated Communities in Andhra Pradesh | MegEstates', 'desc' => 'Plots and homes in semi-gated communities.'],
    'standalone' => ['filter' => ['community' => 'standalone'], 'h1' => 'Standalone properties', 'title' => 'Standalone Apartments & Houses in Andhra Pradesh | MegEstates', 'desc' => 'Standalone apartments and independent properties.'],
];

function route_request(string $path, string $method): void
{
    if ($method === 'POST' && $path === '/enquire') handle_enquiry();
    if ($method !== 'GET' && $method !== 'HEAD') { http_response_code(405); exit; }

    match (true) {
        $path === '/' => page_home(),
        $path === '/properties' => page_listing(),
        isset(CATEGORIES[ltrim($path, '/')]) => page_listing(ltrim($path, '/')),
        (bool) preg_match('#^/properties/([a-z0-9-]+)$#', $path, $m) => page_property($m[1]),
        $path === '/blog' => page_blog(),
        (bool) preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m) => page_post($m[1]),
        $path === '/nri' => page_nri(),
        $path === '/contact' => page_contact(),
        $path === '/thank-you' => page_thanks(),
        $path === '/sitemap.xml' => page_sitemap(),
        $path === '/robots.txt' => page_robots(),
        default => not_found(),
    };
}

// ---------- Data ----------
function find_properties(array $f = [], int $limit = 0): array
{
    $where = ['published = 1'];
    $args = [];
    foreach (['type', 'community', 'city', 'project_status', 'developer'] as $k) {
        if (!empty($f[$k])) { $where[] = "$k = ?"; $args[] = $f[$k]; }
    }
    if (!empty($f['featured'])) $where[] = 'featured = 1';
    if (!empty($f['not'])) { $where[] = 'id != ?'; $args[] = $f['not']; }
    $sql = 'SELECT * FROM properties WHERE ' . implode(' AND ', $where)
        . " ORDER BY CASE project_status WHEN 'ongoing' THEN 0 WHEN 'upcoming' THEN 1 WHEN 'ready' THEN 2 ELSE 3 END, featured DESC, sort, id DESC";
    if ($limit) $sql .= ' LIMIT ' . (int) $limit;
    return all($sql, $args);
}
function property_agents(int $id): array
{
    return all('SELECT u.* FROM users u JOIN property_agents pa ON pa.user_id = u.id WHERE pa.property_id = ? AND u.active = 1 ORDER BY pa.sort, u.name', [$id]);
}
function cities(): array
{
    return array_column(all("SELECT DISTINCT city FROM properties WHERE published = 1 AND city != '' ORDER BY city"), 'city');
}
function contact_numbers(?array $agent = null): array
{
    return [
        'phone' => $agent['phone'] ?? '' ?: setting('phone'),
        'whatsapp' => $agent['whatsapp'] ?? '' ?: (setting('whatsapp') ?: setting('phone')),
    ];
}
function org_jsonld(): array
{
    $org = ['@context' => 'https://schema.org', '@type' => 'RealEstateAgent', 'name' => 'MegEstates', 'url' => abs_url('/'),
        'logo' => abs_url('assets/brand/logo-mark.png'), 'areaServed' => 'Andhra Pradesh, India'];
    if (setting('phone')) $org['telephone'] = setting('phone');
    if (setting('email')) $org['email'] = setting('email');
    if (setting('office_address')) $org['address'] = setting('office_address');
    return $org;
}

// ---------- Pages ----------
function page_home(): never
{
    // Featured first, topped up with other projects so the grid fills complete rows
    $featured = find_properties(['featured' => 1], 6);
    $ids = array_column($featured, 'id');
    foreach (find_properties([], 12) as $extra) {
        if (count($featured) >= 6 || (count($featured) % 3 === 0 && count($featured) >= 3)) break;
        if (!in_array($extra['id'], $ids)) $featured[] = $extra;
    }
    $counts = [];
    foreach (all("SELECT type, COUNT(*) n FROM properties WHERE published = 1 GROUP BY type") as $r) $counts[$r['type']] = (int) $r['n'];
    foreach (all("SELECT community, COUNT(*) n FROM properties WHERE published = 1 AND community != '' GROUP BY community") as $r) $counts['c:' . $r['community']] = (int) $r['n'];
    $posts = all('SELECT * FROM posts WHERE published = 1 ORDER BY published_at DESC LIMIT 3');
    render('home', [
        'title' => 'MegEstates | Plots, Apartments & Gated Communities in Andhra Pradesh',
        'description' => 'Plots, apartments and gated communities across Andhra Pradesh. See layout plans and documents, book a site visit or a video walkthrough from anywhere.',
        'canonical' => abs_url('/'),
        'featured' => $featured, 'counts' => $counts, 'posts' => $posts, 'cities' => cities(),
        'jsonld' => [org_jsonld()],
        'page_class' => 'home',
    ]);
}

function page_listing(?string $category = null): never
{
    $cat = $category ? CATEGORIES[$category] : null;
    $f = $cat['filter'] ?? [];
    foreach (['type', 'community', 'city'] as $k) {
        $v = (string) ($_GET[$k] ?? '');
        if ($v !== '' && !isset($f[$k])) $f[$k] = substr($v, 0, 60);
    }
    $status = (string) ($_GET['status'] ?? '');
    if (isset(PROJECT_STATUS[$status])) $f['project_status'] = $status;
    $items = find_properties($f);
    $filtered = array_diff_key($f, $cat['filter'] ?? []);
    render('listing', [
        'title' => $cat['title'] ?? 'Properties for Sale in Andhra Pradesh | MegEstates',
        'description' => $cat['desc'] ?? 'Browse plots, apartments, villas and gated communities from MegEstates across Andhra Pradesh.',
        'canonical' => abs_url($category ? "/$category" : '/properties'),
        'noindex' => (bool) $filtered,
        'h1' => $cat['h1'] ?? 'All properties',
        'items' => $items, 'f' => $f, 'category' => $category, 'cities' => cities(),
        'page_class' => 'listing',
    ]);
}

function page_property(string $slug): never
{
    $p = one('SELECT * FROM properties WHERE slug = ?', [$slug]);
    // Unpublished pages are only visible to the team, as a preview
    if (!$p || (!$p['published'] && !current_user())) not_found();
    $images = all('SELECT * FROM property_images WHERE property_id = ? ORDER BY sort, id', [$p['id']]);
    if (!$images && $p['cover_image']) $images = [['path' => $p['cover_image'], 'caption' => $p['title']]];
    $agents = property_agents((int) $p['id']);
    // ?agent=slug (one or more, comma separated) chooses which team members appear, e.g. per ad campaign
    $pick = array_filter(explode(',', (string) ($_GET['agent'] ?? $_GET['agents'] ?? '')));
    if ($pick) {
        $chosen = all('SELECT * FROM users WHERE active = 1 AND slug IN (' . implode(',', array_fill(0, count($pick), '?')) . ')', array_values($pick));
        if ($chosen) $agents = $chosen;
    }
    $similar = find_properties(['type' => $p['type'], 'not' => $p['id']], 3);
    if (count($similar) < 3) {
        $ids = array_column($similar, 'id');
        foreach (find_properties(['not' => $p['id']], 6) as $s) if (count($similar) < 3 && !in_array($s['id'], $ids)) $similar[] = $s;
    }
    $faqs = json_list($p['faqs']);
    $url = abs_url('/properties/' . $p['slug']);
    $listing = ['@context' => 'https://schema.org', '@type' => 'RealEstateListing', 'name' => $p['title'], 'url' => $url,
        'description' => $p['seo_description'] ?: $p['summary'], 'datePosted' => date('Y-m-d', strtotime($p['created_at']))];
    if ($p['cover_image']) $listing['image'] = abs_url(img_src($p['cover_image'], 1600));
    if ($p['price_from']) $listing['offers'] = ['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (int) $p['price_from']];
    $jsonld = [$listing, ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => abs_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Properties', 'item' => abs_url('/properties')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $p['title'], 'item' => $url],
    ]]];
    if ($faqs) $jsonld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => [
        '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
    render('property', [
        'title' => $p['seo_title'] ?: $p['title'] . ', ' . $p['location'] . ' | ' . $p['developer'],
        'description' => $p['seo_description'] ?: $p['summary'],
        'canonical' => $url,
        'og_image' => $p['cover_image'] ? abs_url(img_src($p['cover_image'], 1600)) : null,
        'noindex' => !$p['published'],
        'p' => $p, 'images' => $images, 'agents' => $agents, 'similar' => $similar, 'faqs' => $faqs,
        'contact' => contact_numbers($agents[0] ?? null),
        'jsonld' => $jsonld, 'page_class' => 'property', 'enquire_property' => $p,
    ]);
}

function page_blog(): never
{
    $posts = all('SELECT * FROM posts WHERE published = 1 ORDER BY published_at DESC');
    render('blog', [
        'title' => 'Blog: Buying Plots & Homes in Andhra Pradesh | MegEstates',
        'description' => 'Guides on buying plots and apartments in Andhra Pradesh: documents, approvals, NRI purchases and more.',
        'canonical' => abs_url('/blog'), 'posts' => $posts, 'page_class' => 'blog',
    ]);
}

function page_post(string $slug): never
{
    $post = one('SELECT p.*, u.name author FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE p.slug = ?', [$slug]);
    if (!$post || (!$post['published'] && !current_user())) not_found();
    $url = abs_url('/blog/' . $post['slug']);
    $article = ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post['title'], 'url' => $url,
        'description' => $post['seo_description'] ?: $post['excerpt'], 'publisher' => ['@type' => 'Organization', 'name' => 'MegEstates', 'logo' => ['@type' => 'ImageObject', 'url' => abs_url('assets/brand/logo-mark.png')]],
        'datePublished' => date('c', strtotime($post['published_at'] ?: $post['created_at'])), 'dateModified' => date('c', strtotime($post['updated_at']))];
    if ($post['cover_image']) $article['image'] = abs_url(img_src($post['cover_image'], 1600));
    if ($post['author']) $article['author'] = ['@type' => 'Person', 'name' => $post['author']];
    $more = all('SELECT * FROM posts WHERE published = 1 AND id != ? ORDER BY published_at DESC LIMIT 3', [$post['id']]);
    render('post', [
        'title' => $post['seo_title'] ?: $post['title'] . ' | MegEstates',
        'description' => $post['seo_description'] ?: $post['excerpt'],
        'keywords' => $post['keywords'],
        'canonical' => $url, 'noindex' => !$post['published'],
        'og_image' => $post['cover_image'] ? abs_url(img_src($post['cover_image'], 1600)) : null,
        'og_type' => 'article',
        'post' => $post, 'more' => $more,
        'jsonld' => [$article], 'page_class' => 'post',
    ]);
}

function page_nri(): never
{
    render('nri', [
        'title' => 'Buy Plots & Homes in Andhra Pradesh from Abroad | NRI Desk | MegEstates',
        'description' => 'Live abroad? See plots on a video call, get documents on WhatsApp and buy in Andhra Pradesh without flying down. Talk to the MegEstates team.',
        'canonical' => abs_url('/nri'), 'featured' => find_properties(['featured' => 1], 3), 'page_class' => 'nri',
        'form_defaults' => ['interest' => 'video', 'nri' => true],
    ]);
}

function page_contact(): never
{
    render('contact', [
        'title' => 'Contact MegEstates | Site Visits, Prices & Brochures',
        'description' => 'Call, WhatsApp or send an enquiry to the MegEstates team for prices, layout plans and site visits.',
        'canonical' => abs_url('/contact'), 'page_class' => 'contact', 'jsonld' => [org_jsonld()],
    ]);
}

function page_thanks(): never
{
    start_session();
    // Conversions fire once per enquiry, so a refresh doesn't count twice
    $conv = $_SESSION['conversion'] ?? null;
    unset($_SESSION['conversion']);
    $p = !empty($_GET['p']) ? one('SELECT * FROM properties WHERE slug = ?', [(string) $_GET['p']]) : null;
    $agent = $conv && $conv['agent_id'] ? one('SELECT * FROM users WHERE id = ?', [$conv['agent_id']]) : null;
    render('thanks', [
        'title' => 'Thank you | MegEstates', 'noindex' => true, 'p' => $p, 'conv' => $conv,
        'contact' => contact_numbers($agent), 'agent' => $agent, 'page_class' => 'thanks', 'sticky' => false,
    ]);
}

function page_sitemap(): never
{
    header('Content-Type: application/xml; charset=UTF-8');
    $urls = [['/', null], ['/properties', null], ['/blog', null], ['/nri', null], ['/contact', null]];
    foreach (array_keys(CATEGORIES) as $c) $urls[] = ["/$c", null];
    foreach (all('SELECT slug, updated_at FROM properties WHERE published = 1') as $r) $urls[] = ['/properties/' . $r['slug'], $r['updated_at']];
    foreach (all('SELECT slug, updated_at FROM posts WHERE published = 1') as $r) $urls[] = ['/blog/' . $r['slug'], $r['updated_at']];
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as [$u, $mod]) {
        echo '  <url><loc>' . h(abs_url($u)) . '</loc>' . ($mod ? '<lastmod>' . date('Y-m-d', strtotime($mod)) . '</lastmod>' : '') . "</url>\n";
    }
    echo "</urlset>\n";
    exit;
}

function page_robots(): never
{
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /thank-you\nSitemap: " . abs_url('/sitemap.xml') . "\n";
    exit;
}

// ---------- Enquiry form ----------
function form_stamp(): string
{
    $t = (string) time();
    return $t . '.' . substr(hash_hmac('sha256', $t, setting('app_secret', 'meg')), 0, 16);
}

function handle_enquiry(): never
{
    $in = fn ($k, $max = 200) => trim(mb_substr((string) ($_POST[$k] ?? ''), 0, $max));
    $back = $in('page', 300) ?: '/';
    $back = str_starts_with($back, '/') && !str_starts_with($back, '//') ? $back : '/';

    // Bots fill the hidden field or submit instantly; quietly accept and drop them
    [$t, $sig] = array_pad(explode('.', $in('stamp', 64)), 2, '');
    $validStamp = hash_equals(substr(hash_hmac('sha256', $t, setting('app_secret', 'meg')), 0, 16), $sig) && (time() - (int) $t) >= 2;
    if ($in('website') !== '' || !$validStamp) redirect('/thank-you');
    if (too_many('lead', 8, 3600)) {
        flash('We have received several enquiries from this connection. Please call or WhatsApp us instead.', 'err');
        redirect($back . '#enquire');
    }

    $lead = [
        'name' => $in('name', 80),
        'country_code' => isset(COUNTRY_CODES[$in('country_code', 8)]) ? $in('country_code', 8) : '+91',
        'phone' => digits($in('phone', 30)),
        'email' => $in('email', 120),
        'interest' => isset(INTERESTS[$in('interest', 20)]) ? $in('interest', 20) : 'price',
        'message' => $in('message', 1000),
    ];
    $errors = [];
    if (mb_strlen($lead['name']) < 2) $errors[] = 'your name';
    if (strlen($lead['phone']) < 6 || strlen($lead['phone']) > 15) $errors[] = 'a valid phone number';
    if ($lead['email'] !== '' && !filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'a valid e-mail (or leave it empty)';
    if ($errors) {
        start_session();
        $_SESSION['form_old'] = $_POST;
        flash('Please enter ' . implode(', ', $errors) . '.', 'err');
        redirect($back . '#enquire');
    }

    $property = $in('property') !== '' ? one('SELECT * FROM properties WHERE slug = ?', [$in('property', 120)]) : null;
    $agent = $in('agent') !== '' ? one('SELECT * FROM users WHERE slug = ? AND active = 1', [$in('agent', 80)]) : null;
    if (!$agent && $property) $agent = property_agents((int) $property['id'])[0] ?? null;

    $lead += [
        'property_id' => $property['id'] ?? null,
        'agent_id' => $agent['id'] ?? null,
        'is_nri' => ($lead['country_code'] !== '+91' || !empty($_POST['is_nri'])) ? 1 : 0,
        'form' => $in('form', 40), 'page' => $back,
        'utm_source' => $in('utm_source'), 'utm_medium' => $in('utm_medium'), 'utm_campaign' => $in('utm_campaign'),
        'utm_term' => $in('utm_term'), 'utm_content' => $in('utm_content'),
        'gclid' => $in('gclid', 300), 'fbclid' => $in('fbclid', 300), 'referrer' => $in('referrer', 300),
        'ip' => client_ip(), 'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
    ];
    $cols = array_keys($lead);
    q('INSERT INTO leads (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($lead));
    $lead['id'] = (int) db()->lastInsertId();
    hit('lead');
    notify_lead($lead, $property, $agent);

    start_session();
    unset($_SESSION['form_old']);
    $_SESSION['conversion'] = ['id' => $lead['id'], 'name' => $lead['name'], 'agent_id' => $lead['agent_id'],
        'property' => $property['title'] ?? '', 'interest' => $lead['interest']];
    redirect('/thank-you' . ($property ? '?p=' . rawurlencode($property['slug']) : ''));
}
