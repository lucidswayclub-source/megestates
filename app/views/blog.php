<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= url('/') ?>">Home</a><span>/</span><span aria-current="page">Blog</span></nav>
    <h1 class="h1">Buyer guides</h1>
    <p class="lead">Plain answers on buying plots and homes in Andhra Pradesh: documents, approvals, buying from abroad and more.</p>
  </div>
</section>
<section class="section section-tight">
  <div class="wrap">
    <?php if ($posts): ?>
      <div class="grid-posts"><?php foreach ($posts as $post) echo view('partials/post_card', ['post' => $post]); ?></div>
    <?php else: ?>
      <div class="empty"><p><b>Articles are on their way.</b></p><p>Meanwhile, ask us anything about buying a plot or home.</p></div>
    <?php endif ?>
  </div>
</section>
