<?php $v = fn ($k) => h((string) ($row[$k] ?? '')); ?>
<p><a href="<?= url('/admin/posts') ?>">&larr; All articles</a></p>
<div class="a-head">
  <h1><?= h($title) ?></h1>
  <?php if ($id): ?><a class="a-btn a-btn-line" href="<?= url('/blog/' . $row['slug']) ?>" target="_blank" rel="noopener"><?= !empty($row['published']) ? 'View' : 'Preview' ?> &nearr;</a><?php endif ?>
</div>
<?php if ($errors): ?><div class="a-error"><?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach ?></div><?php endif ?>
<form method="post" enctype="multipart/form-data" class="a-form a-form-wide">
  <?= csrf_field() ?>
  <section class="a-panel">
    <label>Title *<input name="title" required maxlength="160" value="<?= $v('title') ?>"></label>
    <label>Short summary <small>(shown on cards)</small><textarea name="excerpt" rows="2" maxlength="400"><?= $v('excerpt') ?></textarea></label>
    <label>Article
      <small>## Heading &middot; **bold** &middot; *italic* &middot; [link text](https://…) &middot; - list item &middot; blank line between paragraphs</small>
      <textarea name="body" rows="22" class="a-mono"><?= $v('body') ?></textarea></label>
    <label>Cover image
      <?php if (!empty($row['cover_image'])): ?><img class="a-preview" src="<?= h(img_src($row['cover_image'], 400)) ?>" alt=""><?php endif ?>
      <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
  </section>
  <section class="a-panel">
    <h2>Search</h2>
    <label>Target phrases <small>(comma separated, for your reference)</small><input name="keywords" value="<?= $v('keywords') ?>"></label>
    <label>Search title<input name="seo_title" maxlength="120" value="<?= $v('seo_title') ?>"></label>
    <label>Search description<textarea name="seo_description" rows="2" maxlength="320"><?= $v('seo_description') ?></textarea></label>
    <label>Page address<input name="slug" value="<?= $v('slug') ?>" placeholder="made from the title if empty"></label>
  </section>
  <div class="a-savebar">
    <label class="a-inline"><input type="checkbox" name="published" value="1"<?= !empty($row['published']) ? ' checked' : '' ?>> Published</label>
    <button class="a-btn" type="submit">Save</button>
  </div>
</form>
<?php if ($id): ?>
<form method="post" action="<?= url("/admin/posts/$id/delete") ?>" class="a-delete" data-confirm="Delete this article?">
  <?= csrf_field() ?><button type="submit" class="a-link a-danger">Delete this article</button>
</form>
<?php endif ?>
