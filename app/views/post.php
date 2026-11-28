<article class="article">
  <header class="wrap article-head">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('/blog') ?>">Blog</a></nav>
    <?php if (!$post['published']): ?><p class="preview-note">Draft preview: only signed-in team members can see this article.</p><?php endif ?>
    <h1 class="h1"><?= h($post['title']) ?></h1>
    <p class="article-meta"><?= h(date_fmt($post['published_at'] ?: $post['created_at'])) ?><?= $post['author'] ? ' &middot; ' . h($post['author']) : '' ?></p>
  </header>
  <?php if ($post['cover_image']): ?>
    <figure class="wrap article-cover"><img src="<?= h(img_src($post['cover_image'], 1600)) ?>" srcset="<?= h(img_srcset($post['cover_image'])) ?>" sizes="(min-width: 860px) 820px, 100vw" alt="" width="1600" height="900"></figure>
  <?php endif ?>
  <div class="wrap article-grid">
    <div class="prose"><?= markdown($post['body']) ?></div>
    <aside class="article-aside">
      <div class="form-card" id="enquire">
        <p class="form-title">Looking to buy?</p>
        <p class="form-sub">Tell us what you need and we'll share options.</p>
        <?= view('partials/lead_form', ['form_id' => 'blog-post']) ?>
      </div>
    </aside>
  </div>
</article>

<?php if ($more): ?>
<section class="section">
  <div class="wrap">
    <div class="sec-head"><h2 class="h2">More guides</h2></div>
    <div class="grid-posts"><?php foreach ($more as $m) echo view('partials/post_card', ['post' => $m]); ?></div>
  </div>
</section>
<?php endif ?>
