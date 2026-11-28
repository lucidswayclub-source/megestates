<div class="a-head"><h1>Properties</h1><a class="a-btn" href="<?= url('/admin/properties/new') ?>">Add property</a></div>
<div class="a-scroll">
<table class="a-table a-table-lines">
  <thead><tr><th></th><th>Property</th><th>Type</th><th>Status</th><th>Leads</th><th>Ad link</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="a-thumb"><?php if ($r['cover_image']): ?><img src="<?= h(img_src($r['cover_image'], 400)) ?>" alt="" loading="lazy"><?php endif ?></td>
      <td><a href="<?= url('/admin/properties/' . $r['id']) ?>"><b><?= h($r['title']) ?></b></a><br><span class="a-muted"><?= h($r['developer']) ?> &middot; <?= h($r['location']) ?> &middot; <?= (int) $r['photos'] ?> photos</span></td>
      <td><?= h(PROPERTY_TYPES[$r['type']] ?? $r['type']) ?><?= $r['community'] ? '<br><span class="a-muted">' . h(COMMUNITY_TYPES[$r['community']] ?? '') . '</span>' : '' ?></td>
      <td><?= $r['published'] ? '<span class="a-status s-won">Live</span>' : '<span class="a-status">Hidden</span>' ?><?= $r['featured'] ? ' <span class="tag">Featured</span>' : '' ?><br><span class="a-muted"><?= h(PROJECT_STATUS[$r['project_status']] ?? '') ?></span></td>
      <td><a href="<?= url('/admin/leads?property=' . $r['id']) ?>"><?= (int) $r['leads'] ?></a></td>
      <td><input class="a-copy" readonly value="<?= h(abs_url('/properties/' . $r['slug'])) ?>" aria-label="Page link for <?= h($r['title']) ?>"><a href="<?= url('/properties/' . $r['slug']) ?>" target="_blank" rel="noopener">Open &nearr;</a></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
</div>
<p class="a-muted small">Use the page link as the landing page in Meta and Google ads. Add <code>?agent=name-slug</code> to show a particular team member and assign their leads to them, plus your usual <code>utm_</code> tags.</p>
