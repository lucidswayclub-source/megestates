<div class="a-head"><h1>Blog</h1><a class="a-btn" href="<?= url('/admin/posts/new') ?>">Write an article</a></div>
<?php if ($rows): ?>
<table class="a-table a-table-lines">
  <thead><tr><th>Article</th><th>Status</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= url('/admin/posts/' . $r['id']) ?>"><b><?= h($r['title']) ?></b></a><br><span class="a-muted"><?= h($r['keywords']) ?></span></td>
      <td><?= $r['published'] ? '<span class="a-status s-won">Published</span>' : '<span class="a-status">Draft</span>' ?></td>
      <td class="nowrap a-muted"><?= h(date_fmt($r['published_at'] ?: $r['created_at'])) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="a-empty">No articles yet.</p><?php endif ?>
<p class="a-muted small">Write for one search phrase per article, e.g. "plots in Vizag for NRIs". Use it in the title, the first paragraph and one heading.</p>
