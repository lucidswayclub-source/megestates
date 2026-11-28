<?php $mosaic = array_slice(array_values(array_filter($featured, fn ($p) => $p['cover_image'])), 0, 3); ?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1>Plots and homes across Andhra Pradesh</h1>
      <p class="lead">Layout plans and documents shared before you visit, whether you're in India or abroad.</p>
      <form class="search" action="<?= url('/properties') ?>" method="get" role="search">
        <label><span class="sr-only">Property type</span>
          <select name="type">
            <option value="">All property types</option>
            <?php foreach (PROPERTY_TYPES as $k => $label): ?><option value="<?= $k ?>"><?= h($label) ?></option><?php endforeach ?>
          </select>
        </label>
        <label><span class="sr-only">City</span>
          <select name="city">
            <option value="">All locations</option>
            <?php foreach ($cities as $c): ?><option><?= h($c) ?></option><?php endforeach ?>
          </select>
        </label>
        <button class="btn btn-gold" type="submit">Search</button>
      </form>
      <p class="hero-alt"><a href="<?= url('/nri') ?>">Living abroad? Book a video walkthrough &rarr;</a></p>
    </div>
    <?php if ($mosaic): ?>
    <div class="hero-mosaic" aria-hidden="true">
      <?php foreach ($mosaic as $i => $m): ?>
        <a class="mosaic-<?= $i ?>" href="<?= url('/properties/' . $m['slug']) ?>" tabindex="-1">
          <img src="<?= h(img_src($m['cover_image'], $i ? 400 : 800)) ?>" alt="" width="800" height="600"<?= $i ? ' loading="lazy"' : '' ?>>
          <span><?= h($m['title']) ?><small><?= h($m['city'] ?: $m['location']) ?></small></span>
        </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="sec-head sec-head-row" data-reveal>
      <h2 class="h2">Our projects</h2>
      <a class="link-arrow" href="<?= url('/properties') ?>">All properties</a>
    </div>
    <div class="grid-cards">
      <?php foreach ($featured as $p) echo view('partials/card', ['p' => $p]); ?>
    </div>
  </div>
</section>

<?= view('partials/enquire_block', ['form_id' => 'home']) ?>
