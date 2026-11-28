<article class="post-card" data-reveal>
  <a href="<?= url('/blog/' . $post['slug']) ?>">
    <?php if ($post['cover_image']): ?>
      <div class="post-img"><img src="<?= h(img_src($post['cover_image'], 800)) ?>" alt="" loading="lazy" width="800" height="450"></div>
    <?php endif ?>
    <div class="post-body">
      <p class="post-date"><?= h(date_fmt($post['published_at'] ?: $post['created_at'])) ?></p>
      <h3><?= h($post['title']) ?></h3>
      <p><?= h($post['excerpt']) ?></p>
    </div>
  </a>
</article>
