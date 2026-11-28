<?php
$attributes = json_list($p['attributes']);
$highlights = lines($p['highlights']);
$amenities = lines($p['amenities']);
$area = area_text($p);
$facts = array_filter([
    ['Price', price_text($p)],
    $area ? [$p['type'] === 'plots' ? 'Plot sizes' : 'Area', $area] : null,
    $p['units_total'] ? [$p['type'] === 'plots' ? 'Plots' : 'Units', (string) $p['units_total']] : null,
    $p['approvals'] ? ['Approval', $p['approvals']] : null,
    !$p['approvals'] && !empty(COMMUNITY_TYPES[$p['community']]) ? ['Community', COMMUNITY_TYPES[$p['community']]] : null,
]);
$mapUrl = $p['lat'] && $p['lng'] ? 'https://www.google.com/maps/search/?api=1&query=' . $p['lat'] . ',' . $p['lng'] : ($p['location'] ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($p['title'] . ', ' . $p['location']) : '');
$waText = 'Hi, I would like the price and details of ' . $p['title'] . ($p['location'] ? ', ' . $p['location'] : '') . '.';
$total = count($images);
$tourHref = $p['tour_url'] ? (preg_match('#^https?://#', $p['tour_url']) ? $p['tour_url'] : url($p['tour_url'])) : '';
?>
<nav class="crumbs wrap" aria-label="Breadcrumb">
  <a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('/properties') ?>">Properties</a><span>/</span><span aria-current="page"><?= h($p['title']) ?></span>
</nav>

<?php if (!$p['published']): ?><p class="wrap preview-note">Preview: this property is not published yet. Only signed-in team members can see it.</p><?php endif ?>

<header class="wrap prop-head">
  <p class="prop-tags">
    <span class="badge badge-<?= h($p['project_status']) ?>"><?= h(PROJECT_STATUS[$p['project_status']] ?? '') ?></span>
    <span><?= h(PROPERTY_TYPES[$p['type']] ?? '') ?></span>
  </p>
  <h1 class="prop-title"><span class="h1-main"><?= h($p['developer']) ?></span> <span class="h1-sub"><?= h($p['title']) ?></span></h1>
  <?php if ($p['tagline']): ?><p class="prop-tagline"><?= h($p['tagline']) ?></p><?php endif ?>
  <p class="prop-loc">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
    <?= h($p['location']) ?><?php if ($mapUrl): ?> &middot; <a href="#location">Map</a><?php endif ?>
    <?php if ($p['ref_no']): ?><span class="ref">Ref. <?= h($p['ref_no']) ?></span><?php endif ?>
  </p>
</header>

<?php if ($images): ?>
<section class="wrap gallery<?= $total === 1 ? ' gallery-single' : '' ?>" aria-label="Photos" data-gallery>
  <div class="gallery-track">
    <?php foreach ($images as $i => $img): ?>
      <figure class="g-item<?= $i === 0 ? ' g-main' : '' ?><?= $i > 4 ? ' g-extra' : '' ?>">
        <button type="button" class="g-open" data-index="<?= $i ?>" aria-label="Open photo <?= $i + 1 ?> of <?= $total ?>">
          <img src="<?= h(img_src($img['path'], $i === 0 ? 1600 : 800)) ?>" srcset="<?= h(img_srcset($img['path'])) ?>" sizes="<?= $i === 0 ? '(min-width: 900px) 60vw, 100vw' : '(min-width: 900px) 20vw, 100vw' ?>" alt="<?= h($img['caption'] ?: $p['title']) ?>" width="1600" height="1000"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
        </button>
        <?php if ($img['caption']): ?><figcaption><?= h($img['caption']) ?></figcaption><?php endif ?>
      </figure>
    <?php endforeach ?>
  </div>
  <?php if ($total > 1): ?><button type="button" class="g-all" data-index="0">View all <?= $total ?> photos</button><?php endif ?>
  <?php if ($p['tour_url']): ?><a class="g-tour" href="<?= h($tourHref) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>Watch the fly-in</a><?php endif ?>
  <?php if ($p['image_note']): ?><p class="img-note"><?= h($p['image_note']) ?></p><?php endif ?>
</section>
<?php endif ?>

<div class="wrap prop-grid">
  <div class="pf-top">
    <dl class="keyfacts" data-reveal>
      <?php foreach ($facts as [$k, $v]): ?><div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div><?php endforeach ?>
    </dl>
    <?php if ($p['price_note']): ?><p class="price-note"><?= h($p['price_note']) ?></p><?php endif ?>
    <?php if ($p['summary']): ?><p class="prop-summary"><?= h($p['summary']) ?></p><?php endif ?>
  </div>

  <aside class="pf-aside" id="enquire" aria-label="Enquire about <?= h($p['title']) ?>">
    <div class="form-card form-card-prop">
      <p class="form-title">Get the price list &amp; layout plan</p>
      <p class="form-sub">for <?= h($p['title']) ?>, on WhatsApp or e-mail</p>
      <?= view('partials/lead_form', ['property' => $p, 'agents' => $agents, 'form_id' => 'property']) ?>
    </div>
    <div class="agents">
      <?php if ($agents): foreach ($agents as $a): $num = $a['whatsapp'] ?: $a['phone']; ?>
        <div class="agent">
          <span class="avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($a['name'], 0, 1))) ?></span>
          <div><b><?= h($a['name']) ?></b><span><?= h($a['title'] ?: 'MegEstates') ?></span></div>
          <div class="agent-cta">
            <?php if ($a['phone']): ?><a href="<?= h(tel_href($a['phone'])) ?>" aria-label="Call <?= h($a['name']) ?>" data-track="call"><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.6a1 1 0 0 1-.25 1z"/></svg></a><?php endif ?>
            <?php if ($num): ?><a class="wa" href="<?= h(wa_link($num, $waText)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= h($a['name']) ?>" data-track="whatsapp"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6-.3.4c-.1.1-.2.3-.1.5.2.3.7 1.2 1.6 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg></a><?php endif ?>
          </div>
        </div>
      <?php endforeach; elseif ($contact['phone'] || $contact['whatsapp']): ?>
        <div class="agent">
          <span class="avatar" aria-hidden="true">M</span>
          <div><b>MegEstates sales team</b><span>Prices, plots and site visits</span></div>
          <div class="agent-cta">
            <?php if ($contact['phone']): ?><a href="<?= h(tel_href($contact['phone'])) ?>" aria-label="Call MegEstates" data-track="call"><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.6a1 1 0 0 1-.25 1z"/></svg></a><?php endif ?>
            <?php if ($contact['whatsapp']): ?><a class="wa" href="<?= h(wa_link($contact['whatsapp'], $waText)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp MegEstates" data-track="whatsapp"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6-.3.4c-.1.1-.2.3-.1.5.2.3.7 1.2 1.6 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg></a><?php endif ?>
          </div>
        </div>
      <?php endif ?>
    </div>
  </aside>

  <div class="pf-rest">
    <section class="pblock" id="overview" data-reveal>
      <h2>Overview</h2>
      <?php if ($highlights): ?>
        <ul class="ticks ticks-2"><?php foreach ($highlights as $hl): ?><li><?= h($hl) ?></li><?php endforeach ?></ul>
      <?php endif ?>
      <?php if ($p['description']): ?><div class="prose"><?= markdown($p['description']) ?></div><?php endif ?>
      <?php if ($attributes): ?>
        <dl class="attrs"><?php foreach ($attributes as $a): ?><div><dt><?= h($a['label'] ?? '') ?></dt><dd><?= h($a['value'] ?? '') ?></dd></div><?php endforeach ?></dl>
      <?php endif ?>
      <?php if ($p['tour_url'] || $p['video_url'] || $p['brochure_url']): ?>
        <p class="media-links">
          <?php if ($p['tour_url']): ?><a class="btn btn-line" href="<?= h($tourHref) ?>">Watch the fly-in</a><?php endif ?>
          <?php if ($p['video_url']): ?><a class="btn btn-line" href="<?= h($p['video_url']) ?>" target="_blank" rel="noopener">Watch the video</a><?php endif ?>
          <?php if ($p['brochure_url']): ?><a class="btn btn-line" href="#enquire" data-interest="price">Get the brochure</a><?php endif ?>
        </p>
      <?php endif ?>
    </section>

    <?php if ($amenities): ?>
    <section class="pblock" id="amenities" data-reveal>
      <h2>Amenities</h2>
      <ul class="amenity-list"><?php foreach ($amenities as $am): ?><li><?= h($am) ?></li><?php endforeach ?></ul>
    </section>
    <?php endif ?>

    <?php if ($p['layout_image']): ?>
    <section class="pblock" id="layout" data-reveal>
      <h2>Layout plan</h2>
      <a class="layout-img" href="<?= h(img_src($p['layout_image'], 1600)) ?>" target="_blank" rel="noopener">
        <img src="<?= h(img_src($p['layout_image'], 1600)) ?>" alt="Layout plan of <?= h($p['title']) ?>" loading="lazy">
      </a>
      <p class="muted small">Tap to open full size. Ask us for the list of open plots.</p>
    </section>
    <?php endif ?>

    <?php if ($mapUrl): ?>
    <section class="pblock" id="location" data-reveal>
      <h2>Location</h2>
      <p><?= h($p['location']) ?></p>
      <?php if ($p['lat'] && $p['lng']): ?>
        <div class="map" data-map="https://maps.google.com/maps?q=<?= h($p['lat'] . ',' . $p['lng']) ?>&amp;z=14&amp;output=embed">
          <button type="button" class="btn btn-line">Show map</button>
        </div>
      <?php endif ?>
      <p><a class="link-arrow" href="<?= h($mapUrl) ?>" target="_blank" rel="noopener">Open in Google Maps</a></p>
    </section>
    <?php endif ?>

    <?php if ($faqs): ?>
    <section class="pblock" id="faqs" data-reveal>
      <h2>Questions buyers ask</h2>
      <?php foreach ($faqs as $f): ?>
        <details class="faq"><summary><?= h($f['q']) ?></summary><p><?= h($f['a']) ?></p></details>
      <?php endforeach ?>
    </section>
    <?php endif ?>
  </div>
</div>

<?php if ($similar): ?>
<section class="section section-tint">
  <div class="wrap">
    <div class="sec-head sec-head-row"><h2 class="h2">Similar properties</h2><a class="link-arrow" href="<?= url('/properties') ?>">View all</a></div>
    <div class="grid-cards"><?php foreach ($similar as $s) echo view('partials/card', ['p' => $s]); ?></div>
  </div>
</section>
<?php endif ?>

<dialog class="lightbox" data-lightbox aria-label="Photos of <?= h($p['title']) ?>">
  <button type="button" class="lb-close" aria-label="Close">&times;</button>
  <button type="button" class="lb-prev" aria-label="Previous photo">&lsaquo;</button>
  <figure><img alt=""><figcaption></figcaption></figure>
  <button type="button" class="lb-next" aria-label="Next photo">&rsaquo;</button>
  <script type="application/json"><?= json_encode(array_map(fn ($i) => ['src' => img_src($i['path'], 1600), 'caption' => $i['caption']], $images), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</dialog>
