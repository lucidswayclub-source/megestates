<?php
$title = $title ?? 'MegEstates';
$description = $description ?? 'Plots, apartments and gated communities across Andhra Pradesh.';
$sticky = $sticky ?? true;
$phone = setting('phone');
$whatsapp = setting('whatsapp') ?: $phone;
$enquireLabel = isset($enquire_property) ? 'Get price' : 'Enquire';
$waText = isset($enquire_property) ? 'Hi MegEstates, I would like the price and details of ' . $enquire_property['title'] . '.' : 'Hi MegEstates, I would like to know about your properties.';
$path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(BASE)), '/');
$nav = ['/properties' => 'Properties', '/nri' => 'NRI desk', '/blog' => 'Blog', '/contact' => 'Contact'];
?><!doctype html>
<html lang="en-IN">
<head>
<meta charset="utf-8">
<script>document.documentElement.className += ' js';</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($description) ?>">
<?php if (!empty($keywords)): ?><meta name="keywords" content="<?= h($keywords) ?>"><?php endif ?>
<?php if (!empty($canonical)): ?><link rel="canonical" href="<?= h($canonical) ?>"><?php endif ?>
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif ?>
<meta name="theme-color" content="#0E0D0B">
<meta property="og:site_name" content="MegEstates">
<meta property="og:type" content="<?= h($og_type ?? 'website') ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($description) ?>">
<?php if (!empty($canonical)): ?><meta property="og:url" content="<?= h($canonical) ?>"><?php endif ?>
<meta property="og:image" content="<?= h($og_image ?? abs_url('assets/brand/logo-mark.png')) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= url('assets/brand/favicon.png') ?>" type="image/png">
<link rel="apple-touch-icon" href="<?= url('assets/brand/apple-touch-icon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Inter:wght@400;500;600&display=swap">
<link rel="stylesheet" href="<?= asset('assets/site.css') ?>">
<?= view('partials/tracking') ?>
<?php foreach ($jsonld ?? [] as $ld): ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endforeach ?>
</head>
<body class="page-<?= h($page_class ?? 'default') ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
  <div class="wrap topbar-row">
    <a class="brand" href="<?= url('/') ?>" aria-label="MegEstates home">
      <picture><source srcset="<?= url('assets/brand/logo-96.webp') ?>" type="image/webp"><img src="<?= url('assets/brand/logo-96.png') ?>" alt="MegEstates" width="147" height="96"></picture>
    </a>
    <nav class="mainnav" id="mainnav" aria-label="Main">
      <?php foreach ($nav as $href => $label): ?>
        <a href="<?= url($href) ?>"<?= $path === $href ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
      <?php endforeach ?>
    </nav>
    <div class="topbar-cta">
      <?php if ($phone): ?><a class="top-call" href="<?= h(tel_href($phone)) ?>" data-track="call"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.6a1 1 0 0 1-.25 1z"/></svg><span><?= h($phone) ?></span></a><?php endif ?>
      <a class="btn btn-gold btn-sm" href="#enquire" data-enquire><?= h($enquireLabel) ?></a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mainnav" aria-label="Menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<?php if ($f = flash()): ?>
  <div class="flash flash-<?= h($f['type']) ?>" role="status"><div class="wrap"><?= h($f['msg']) ?></div></div>
<?php endif ?>

<main id="main"><?= $content ?></main>

<footer class="footer">
  <div class="wrap footer-row">
    <img src="<?= url('assets/brand/logo-96.png') ?>" alt="MegEstates" width="92" height="60" loading="lazy">
    <nav aria-label="Footer">
      <a href="<?= url('/plots') ?>">Plots</a><a href="<?= url('/apartments') ?>">Apartments</a><a href="<?= url('/gated-communities') ?>">Gated communities</a><a href="<?= url('/nri') ?>">NRI desk</a><a href="<?= url('/blog') ?>">Blog</a><a href="<?= url('/contact') ?>">Contact</a>
    </nav>
  </div>
  <div class="wrap footer-base">
    <?php if (setting('office_address')): ?><p><?= h(str_replace(["\r\n", "\n"], ', ', setting('office_address'))) ?></p><?php endif ?>
    <p>Images marked as artist's impressions show proposed developments. Details, prices and approvals are subject to approved documents. &copy; <?= date('Y') ?> MegEstates</p>
  </div>
</footer>

<?php if ($sticky): ?>
<nav class="stickybar" aria-label="Quick contact">
  <?php if ($phone): ?><a href="<?= h(tel_href($phone)) ?>" data-track="call"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.6a1 1 0 0 1-.25 1z"/></svg>Call</a><?php endif ?>
  <?php if ($whatsapp): ?><a class="sb-wa" href="<?= h(wa_link($whatsapp, $waText)) ?>" target="_blank" rel="noopener" data-track="whatsapp"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6-.3.4c-.1.1-.2.3-.1.5.2.3.7 1.2 1.6 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg>WhatsApp</a><?php endif ?>
  <a class="sb-enquire" href="#enquire" data-enquire><?= h($enquireLabel) ?></a>
</nav>
<?php endif ?>
<script src="<?= asset('assets/site.js') ?>" defer></script>
</body>
</html>
