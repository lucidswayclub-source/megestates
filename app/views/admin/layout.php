<?php
$path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(BASE)), '/');
$items = [
    '/admin' => 'Dashboard',
    '/admin/leads' => 'Leads',
    '/admin/properties' => 'Properties',
    '/admin/posts' => 'Blog',
];
if ($me['role'] === 'admin') { $items['/admin/team'] = 'Team'; $items['/admin/settings'] = 'Settings'; }
$isOn = fn ($href) => $href === '/admin' ? $path === '/admin' : str_starts_with($path, $href);
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title ?? 'Admin') ?> · MegEstates admin</title>
<link rel="icon" href="<?= url('assets/brand/favicon.png') ?>" type="image/png">
<link rel="stylesheet" href="<?= asset('assets/admin.css') ?>">
</head>
<body class="admin">
<header class="a-top">
  <a class="a-brand" href="<?= url('/admin') ?>"><img src="<?= url('assets/brand/logo-96.png') ?>" alt="" width="61" height="40"><span>Admin</span></a>
  <button class="a-menu" type="button" aria-expanded="false" aria-controls="a-nav">Menu</button>
  <nav class="a-nav" id="a-nav">
    <?php foreach ($items as $href => $label): ?>
      <a href="<?= url($href) ?>"<?= $isOn($href) ? ' aria-current="page"' : '' ?>><?= h($label) ?><?php if ($href === '/admin/leads' && $new_leads): ?> <b class="pill"><?= $new_leads ?></b><?php endif ?></a>
    <?php endforeach ?>
    <span class="a-nav-sep"></span>
    <a href="<?= url('/') ?>" target="_blank" rel="noopener">View site &nearr;</a>
    <a href="<?= url('/admin/account') ?>"<?= $isOn('/admin/account') ? ' aria-current="page"' : '' ?>><?= h($me['name']) ?></a>
    <form method="post" action="<?= url('/admin/logout') ?>"><?= csrf_field() ?><button type="submit" class="a-link">Sign out</button></form>
  </nav>
</header>
<main class="a-main">
  <?php if ($f = flash()): ?><div class="a-flash a-flash-<?= h($f['type']) ?>" role="status"><?= h($f['msg']) ?></div><?php endif ?>
  <?= $content ?>
</main>
<script src="<?= asset('assets/admin.js') ?>" defer></script>
</body>
</html>
