<div class="a-head"><h1>Dashboard</h1><a class="a-btn" href="<?= url('/admin/properties/new') ?>">Add property</a></div>
<div class="a-stats">
  <a href="<?= url('/admin/leads?status=new') ?>"><b><?= $stats['new'] ?></b><span>New leads to call</span></a>
  <a href="<?= url('/admin/leads?from=' . date('Y-m-d')) ?>"><b><?= $stats['today'] ?></b><span>Leads today</span></a>
  <a href="<?= url('/admin/leads?from=' . date('Y-m-d', strtotime('-6 days'))) ?>"><b><?= $stats['week'] ?></b><span>Last 7 days</span></a>
  <a href="<?= url('/admin/leads?nri=1') ?>"><b><?= $stats['nri'] ?></b><span>NRI leads, 30 days</span></a>
  <a href="<?= url('/admin/properties') ?>"><b><?= $stats['properties'] ?></b><span>Live properties</span></a>
  <a href="<?= url('/admin/posts') ?>"><b><?= $stats['posts'] ?></b><span>Published articles</span></a>
</div>
<div class="a-cols">
  <section class="a-panel">
    <h2>Latest leads</h2>
    <?php if ($recent): ?>
      <table class="a-table"><tbody>
        <?php foreach ($recent as $l): ?>
          <tr>
            <td><a href="<?= url('/admin/leads/' . $l['id']) ?>"><b><?= h($l['name']) ?></b></a><br><span class="a-muted"><?= h($l['property'] ?: 'General enquiry') ?></span></td>
            <td class="nowrap"><?= h($l['country_code'] . ' ' . $l['phone']) ?></td>
            <td><span class="a-status s-<?= h($l['status']) ?>"><?= h(LEAD_STATUS[$l['status']] ?? $l['status']) ?></span></td>
            <td class="a-muted nowrap"><?= h(date_fmt($l['created_at'], 'j M, H:i')) ?></td>
          </tr>
        <?php endforeach ?>
      </tbody></table>
    <?php else: ?>
      <p class="a-muted">No leads yet. They appear here as soon as someone sends an enquiry.</p>
    <?php endif ?>
  </section>
  <div>
    <section class="a-panel">
      <h2>Leads by property <small>30 days</small></h2>
      <?php if ($byProperty): $max = max(array_column($byProperty, 'n')); ?>
        <?php foreach ($byProperty as $r): ?><div class="a-bar"><span><?= h($r['title']) ?></span><i style="width:<?= round($r['n'] / $max * 100) ?>%"></i><b><?= $r['n'] ?></b></div><?php endforeach ?>
      <?php else: ?><p class="a-muted">No data yet.</p><?php endif ?>
    </section>
    <section class="a-panel">
      <h2>Leads by source <small>30 days</small></h2>
      <?php if ($bySource): $max = max(array_column($bySource, 'n')); ?>
        <?php foreach ($bySource as $r): ?><div class="a-bar"><span><?= h($r['src']) ?></span><i style="width:<?= round($r['n'] / $max * 100) ?>%"></i><b><?= $r['n'] ?></b></div><?php endforeach ?>
      <?php else: ?><p class="a-muted">No data yet.</p><?php endif ?>
    </section>
  </div>
</div>
