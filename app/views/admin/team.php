<div class="a-head"><h1>Team</h1><a class="a-btn" href="<?= url('/admin/team/new') ?>">Add team member</a></div>
<table class="a-table a-table-lines">
  <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Ad link name</th><th>Leads</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr<?= $r['active'] ? '' : ' class="a-off"' ?>>
      <td><a href="<?= url('/admin/team/' . $r['id']) ?>"><b><?= h($r['name']) ?></b></a><br><span class="a-muted"><?= h($r['email']) ?></span></td>
      <td><?= $r['role'] === 'admin' ? 'Administrator' : 'Editor' ?><?= $r['active'] ? '' : ' (disabled)' ?></td>
      <td class="nowrap"><?= h($r['phone']) ?></td>
      <td><code><?= h($r['slug']) ?></code></td>
      <td><?= (int) $r['leads'] ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<p class="a-muted small">Editors manage leads, properties and the blog. Administrators can also manage the team and settings.</p>
