<?php $qs = http_build_query(array_filter($f, 'strlen')); ?>
<div class="a-head"><h1>Leads <small><?= $total ?></small></h1><a class="a-btn a-btn-line" href="<?= url('/admin/leads/export' . ($qs ? "?$qs" : '')) ?>">Download CSV</a></div>
<form class="a-filters" method="get">
  <input type="search" name="q" placeholder="Name, phone or e-mail" value="<?= h($f['q']) ?>">
  <select name="status"><option value="">Any status</option><?php foreach (LEAD_STATUS as $k => $l): ?><option value="<?= $k ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach ?></select>
  <select name="property"><option value="">Any property</option><option value="none"<?= $f['property'] === 'none' ? ' selected' : '' ?>>General enquiries</option>
    <?php foreach ($properties as $pr): ?><option value="<?= $pr['id'] ?>"<?= $f['property'] === (string) $pr['id'] ? ' selected' : '' ?>><?= h($pr['title']) ?></option><?php endforeach ?></select>
  <label class="a-inline">From <input type="date" name="from" value="<?= h($f['from']) ?>"></label>
  <label class="a-inline">To <input type="date" name="to" value="<?= h($f['to']) ?>"></label>
  <label class="a-inline"><input type="checkbox" name="nri" value="1"<?= $f['nri'] === '1' ? ' checked' : '' ?>> NRI only</label>
  <button class="a-btn" type="submit">Filter</button>
  <?php if ($qs): ?><a href="<?= url('/admin/leads') ?>">Clear</a><?php endif ?>
</form>
<?php if ($leads): ?>
<div class="a-scroll">
<table class="a-table a-table-lines">
  <thead><tr><th>Received</th><th>Name</th><th>Phone</th><th>Property</th><th>Wants</th><th>Source</th><th>Agent</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($leads as $l):
      $src = $l['gclid'] ? 'Google Ads' : ($l['fbclid'] ? 'Meta ads' : ($l['utm_source'] ?: 'Direct')); ?>
    <tr>
      <td class="nowrap a-muted"><?= h(date_fmt($l['created_at'], 'j M, H:i')) ?></td>
      <td><a href="<?= url('/admin/leads/' . $l['id']) ?>"><b><?= h($l['name']) ?></b></a><?= $l['is_nri'] ? ' <span class="tag">NRI</span>' : '' ?></td>
      <td class="nowrap"><a href="<?= h(tel_href($l['country_code'] . $l['phone'])) ?>"><?= h($l['country_code'] . ' ' . $l['phone']) ?></a></td>
      <td><?= h($l['property'] ?: 'General') ?></td>
      <td><?= h(INTERESTS[$l['interest']] ?? '') ?></td>
      <td><?= h($src) ?><?= $l['utm_campaign'] ? '<br><span class="a-muted">' . h($l['utm_campaign']) . '</span>' : '' ?></td>
      <td><?= h($l['agent'] ?: '–') ?></td>
      <td><span class="a-status s-<?= h($l['status']) ?>"><?= h(LEAD_STATUS[$l['status']] ?? $l['status']) ?></span></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
</div>
<?php if ($total > 50): ?>
  <p class="a-pager">
    <?php if ($page > 1): ?><a href="?<?= h(http_build_query(array_merge(array_filter($f, 'strlen'), ['page' => $page - 1]))) ?>">&larr; Newer</a><?php endif ?>
    <span>Page <?= $page ?> of <?= (int) ceil($total / 50) ?></span>
    <?php if ($page * 50 < $total): ?><a href="?<?= h(http_build_query(array_merge(array_filter($f, 'strlen'), ['page' => $page + 1]))) ?>">Older &rarr;</a><?php endif ?>
  </p>
<?php endif ?>
<?php else: ?>
  <p class="a-empty">No leads match these filters.</p>
<?php endif ?>
