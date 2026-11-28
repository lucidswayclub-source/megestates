<?php
$action = $category ? url('/' . $category) : url('/properties');
$locked = $category ? array_keys(CATEGORIES[$category]['filter']) : [];
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= url('/') ?>">Home</a><span>/</span><span aria-current="page"><?= h($h1) ?></span></nav>
    <h1 class="h1"><?= h($h1) ?></h1>
    <p class="lead"><?= count($items) ?> <?= count($items) === 1 ? 'project' : 'projects' ?>. Tap any project for photos, layout plan and price.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap">
    <form class="filterbar" method="get" action="<?= $action ?>">
      <?php if (!in_array('type', $locked)): ?>
      <label><span>Type</span><select name="type"><option value="">All types</option>
        <?php foreach (PROPERTY_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= ($f['type'] ?? '') === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach ?>
      </select></label>
      <?php endif ?>
      <?php if (!in_array('community', $locked)): ?>
      <label><span>Community</span><select name="community"><option value="">Any</option>
        <?php foreach (COMMUNITY_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= ($f['community'] ?? '') === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach ?>
      </select></label>
      <?php endif ?>
      <label><span>Location</span><select name="city"><option value="">All locations</option>
        <?php foreach ($cities as $c): ?><option<?= ($f['city'] ?? '') === $c ? ' selected' : '' ?>><?= h($c) ?></option><?php endforeach ?>
      </select></label>
      <label><span>Status</span><select name="status"><option value="">Any status</option>
        <?php foreach (PROJECT_STATUS as $k => $l): ?><option value="<?= $k ?>"<?= ($f['project_status'] ?? '') === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach ?>
      </select></label>
      <button class="btn btn-dark" type="submit">Show</button>
    </form>

    <?php if ($items): ?>
      <div class="grid-cards"><?php foreach ($items as $p) echo view('partials/card', ['p' => $p]); ?></div>
    <?php else: ?>
      <div class="empty">
        <p><b>No projects match these filters yet.</b></p>
        <p>New ventures are added often. Tell us what you need and we'll share options as soon as they're open.</p>
        <a class="btn btn-line" href="<?= $action ?>">Clear filters</a>
      </div>
    <?php endif ?>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap"><p class="slim-cta">Can't find the right one? <a class="link-arrow" href="<?= url('/contact') ?>">Tell us what you need</a></p></div>
</section>
