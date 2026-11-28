<?php
$v = fn ($k, $d = '') => h((string) ($p[$k] ?? $d));
$attrText = $p['attributes_text'] ?? implode("\n", array_map(fn ($a) => $a['label'] . ': ' . $a['value'], json_list($p['attributes'] ?? '[]')));
$faqText = $p['faqs_text'] ?? implode("\n\n", array_map(fn ($f) => 'Q: ' . $f['q'] . "\nA: " . $f['a'], json_list($p['faqs'] ?? '[]')));
$sel = fn ($k, $val) => ((string) ($p[$k] ?? '') === (string) $val) ? ' selected' : '';
?>
<p><a href="<?= url('/admin/properties') ?>">&larr; All properties</a></p>
<div class="a-head">
  <h1><?= h($title) ?></h1>
  <?php if ($id): ?><a class="a-btn a-btn-line" href="<?= url('/properties/' . $p['slug']) ?>" target="_blank" rel="noopener"><?= !empty($p['published']) ? 'View page' : 'Preview' ?> &nearr;</a><?php endif ?>
</div>
<?php if ($errors): ?><div class="a-error"><?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach ?></div><?php endif ?>

<form method="post" enctype="multipart/form-data" class="a-form a-form-wide">
  <?= csrf_field() ?>
  <section class="a-panel">
    <h2>Basics</h2>
    <div class="a-grid">
      <label>Property name *<input name="title" required value="<?= $v('title') ?>" placeholder="Gayatri Nagar"></label>
      <label>Developer <small>(shown as the main heading)</small><input name="developer" value="<?= $v('developer', 'MegEstates') ?>"></label>
      <label>Type<select name="type"><?php foreach (PROPERTY_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $sel('type', $k) ?>><?= h($l) ?></option><?php endforeach ?></select></label>
      <label>Community<select name="community"><option value="">Not set</option><?php foreach (COMMUNITY_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $sel('community', $k) ?>><?= h($l) ?></option><?php endforeach ?></select></label>
      <label>Project status<select name="project_status"><?php foreach (PROJECT_STATUS as $k => $l): ?><option value="<?= $k ?>"<?= $sel('project_status', $k) ?>><?= h($l) ?></option><?php endforeach ?></select></label>
      <label>Reference no. <small>(optional)</small><input name="ref_no" value="<?= $v('ref_no') ?>"></label>
    </div>
    <label>One-line pitch<input name="tagline" maxlength="200" value="<?= $v('tagline') ?>" placeholder="Residential plots on 12 m roads, with a resort at the gate"></label>
    <div class="a-checks">
      <label><input type="checkbox" name="published" value="1"<?= !empty($p['published']) ? ' checked' : '' ?>> Live on the website</label>
      <label><input type="checkbox" name="featured" value="1"<?= !empty($p['featured']) ? ' checked' : '' ?>> Show on the homepage</label>
      <label class="a-inline">Order <input type="number" name="sort" value="<?= $v('sort', '0') ?>" class="a-num"></label>
    </div>
  </section>

  <section class="a-panel">
    <h2>Location</h2>
    <div class="a-grid">
      <label>Location shown<input name="location" value="<?= $v('location') ?>" placeholder="VMRDA region, near Visakhapatnam"></label>
      <label>City <small>(used in filters)</small><input name="city" value="<?= $v('city') ?>" placeholder="Visakhapatnam"></label>
      <label>State<input name="state" value="<?= $v('state', 'Andhra Pradesh') ?>"></label>
      <label>Latitude<input name="lat" inputmode="decimal" value="<?= $v('lat') ?>" placeholder="18.0137"></label>
      <label>Longitude<input name="lng" inputmode="decimal" value="<?= $v('lng') ?>" placeholder="83.3764"></label>
    </div>
    <p class="a-muted small">Tip: in Google Maps, long-press the site and copy the two numbers shown.</p>
  </section>

  <section class="a-panel">
    <h2>Price and size</h2>
    <div class="a-grid">
      <label>Price from (₹)<input name="price_from" inputmode="numeric" value="<?= $v('price_from') ?>" placeholder="2500000"></label>
      <label>Price to (₹)<input name="price_to" inputmode="numeric" value="<?= $v('price_to') ?>"></label>
      <label>Or a price label<input name="price_label" value="<?= $v('price_label') ?>" placeholder="Price on request"></label>
      <label>Size from<input name="area_min" inputmode="decimal" value="<?= $v('area_min') ?>"></label>
      <label>Size to<input name="area_max" inputmode="decimal" value="<?= $v('area_max') ?>"></label>
      <label>Unit<select name="area_unit"><?php foreach (['sq. yd.', 'sq. ft.', 'sq. m', 'acres', 'cents'] as $u): ?><option<?= $sel('area_unit', $u) ?>><?= $u ?></option><?php endforeach ?></select></label>
      <label>Number of plots / units<input name="units_total" inputmode="numeric" value="<?= $v('units_total') ?>"></label>
      <label>Approval<input name="approvals" value="<?= $v('approvals') ?>" placeholder="VMRDA layout plan (2021)"></label>
    </div>
    <label>Pricing note<textarea name="price_note" rows="2"><?= $v('price_note') ?></textarea></label>
  </section>

  <section class="a-panel">
    <h2>Photos</h2>
    <?php if ($images): ?>
      <div class="a-photos">
        <?php foreach ($images as $img): ?>
          <div class="a-photo">
            <img src="<?= h(img_src($img['path'], 400)) ?>" alt="" loading="lazy">
            <input name="img[<?= $img['id'] ?>][caption]" value="<?= h($img['caption']) ?>" placeholder="Caption" aria-label="Caption">
            <div class="a-photo-row">
              <label class="a-inline">Order <input type="number" name="img[<?= $img['id'] ?>][sort]" value="<?= (int) $img['sort'] ?>" class="a-num"></label>
              <label class="a-inline a-danger"><input type="checkbox" name="img[<?= $img['id'] ?>][delete]" value="1"> Remove</label>
            </div>
          </div>
        <?php endforeach ?>
      </div>
    <?php endif ?>
    <label>Add photos <small>(JPG, PNG or WebP; you can pick several)</small><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
    <div class="a-grid">
      <label>Cover photo <small>(cards and ad previews)</small>
        <?php if (!empty($p['cover_image'])): ?><img class="a-preview" src="<?= h(img_src($p['cover_image'], 400)) ?>" alt=""><?php endif ?>
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
      <label>Layout plan
        <?php if (!empty($p['layout_image'])): ?><img class="a-preview" src="<?= h(img_src($p['layout_image'], 400)) ?>" alt=""><?php endif ?>
        <input type="file" name="layout" accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <label>Image note <small>(shown under the photos)</small><input name="image_note" value="<?= $v('image_note') ?>" placeholder="Images are artist's impressions."></label>
  </section>

  <section class="a-panel">
    <h2>Description</h2>
    <label>Short summary <small>(top of the page and in search results)</small><textarea name="summary" rows="3" maxlength="600"><?= $v('summary') ?></textarea></label>
    <label>Highlights <small>(one per line)</small><textarea name="highlights" rows="5"><?= $v('highlights') ?></textarea></label>
    <label>Full description <small>(blank line between paragraphs; **bold** works)</small><textarea name="description" rows="8"><?= $v('description') ?></textarea></label>
    <label>Amenities <small>(one per line)</small><textarea name="amenities" rows="5"><?= $v('amenities') ?></textarea></label>
    <label>Details table <small>(one per line, as Label: Value)</small><textarea name="attributes" rows="5" placeholder="Road width: 12 m"><?= h($attrText) ?></textarea></label>
    <label>FAQs <small>(Q: question, next line A: answer, blank line between)</small><textarea name="faqs" rows="8"><?= h($faqText) ?></textarea></label>
  </section>

  <section class="a-panel">
    <h2>Team shown on this page</h2>
    <?php if ($team): ?>
      <div class="a-checks">
        <?php foreach ($team as $t): ?><label><input type="checkbox" name="agents[]" value="<?= $t['id'] ?>"<?= in_array($t['id'], $agents) ? ' checked' : '' ?>> <?= h($t['name']) ?><?= $t['title'] ? ' <span class="a-muted">(' . h($t['title']) . ')</span>' : '' ?></label><?php endforeach ?>
      </div>
      <p class="a-muted small">Leads from this page go to the first person ticked, unless the ad link names someone with <code>?agent=</code>.</p>
    <?php else: ?><p class="a-muted">Add team members under Team to show them here.</p><?php endif ?>
  </section>

  <section class="a-panel">
    <h2>Links and search</h2>
    <div class="a-grid">
      <label>Page address<input name="slug" value="<?= $v('slug') ?>" placeholder="made from the name if empty"></label>
      <label>Video link <small>(YouTube etc.)</small><input name="video_url" type="url" value="<?= $v('video_url') ?>"></label>
      <label>3D tour link<input name="tour_url" value="<?= $v('tour_url') ?>"></label>
      <label>Brochure link<input name="brochure_url" value="<?= $v('brochure_url') ?>"></label>
    </div>
    <label>Search title <small>(about 60 characters)</small><input name="seo_title" maxlength="120" value="<?= $v('seo_title') ?>"></label>
    <label>Search description <small>(about 155 characters)</small><textarea name="seo_description" rows="2" maxlength="320"><?= $v('seo_description') ?></textarea></label>
  </section>

  <div class="a-savebar"><button class="a-btn" type="submit">Save property</button></div>
</form>

<?php if ($id && $me['role'] === 'admin'): ?>
<form method="post" action="<?= url("/admin/properties/$id/delete") ?>" class="a-delete" data-confirm="Delete this property and its photos? Its leads are kept.">
  <?= csrf_field() ?><button type="submit" class="a-link a-danger">Delete this property</button>
</form>
<?php endif ?>
