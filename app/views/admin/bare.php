<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title ?? 'Admin') ?> · MegEstates admin</title>
<link rel="icon" href="<?= url('assets/brand/favicon.png') ?>" type="image/png">
<link rel="stylesheet" href="<?= asset('assets/admin.css') ?>">
</head>
<body class="admin admin-bare">
<main class="a-auth">
  <img src="<?= url('assets/brand/logo-96.png') ?>" alt="MegEstates" width="147" height="96">
  <?= $content ?>
</main>
</body>
</html>
