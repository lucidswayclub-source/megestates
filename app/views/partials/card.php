<?php
// A property card for grids. $p is a properties row.
$facts = array_filter([area_text($p), $p['units_total'] ? $p['units_total'] . ($p['type'] === 'plots' ? ' plots' : ' units') : '', COMMUNITY_TYPES[$p['community']] ?? '']);
?>
<article class="card" data-reveal>
  <a class="card-link" href="<?= url('/properties/' . $p['slug']) ?>">
    <div class="card-img">
      <?php if ($p['cover_image']): ?>
        <img src="<?= h(img_src($p['cover_image'], 800)) ?>" srcset="<?= h(img_srcset($p['cover_image'])) ?>" sizes="(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw" alt="<?= h($p['title']) ?>" loading="lazy" width="800" height="500">
      <?php endif ?>
      <span class="badge badge-<?= h($p['project_status']) ?>"><?= h(PROJECT_STATUS[$p['project_status']] ?? '') ?></span>
    </div>
    <div class="card-body">
      <p class="card-dev"><?= h($p['developer']) ?> &middot; <?= h(PROPERTY_TYPES[$p['type']] ?? '') ?></p>
      <h3><?= h($p['title']) ?></h3>
      <p class="card-loc"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg><?= h($p['location']) ?></p>
      <?php if ($facts): ?><p class="card-facts"><?= implode('<i aria-hidden="true"></i>', array_map('h', $facts)) ?></p><?php endif ?>
      <p class="card-price"><?= h(price_text($p)) ?><span class="card-go">View details</span></p>
    </div>
  </a>
</article>
