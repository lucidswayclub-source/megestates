<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= url('/') ?>">Home</a><span>/</span><span aria-current="page">Contact</span></nav>
    <h1 class="h1">Contact MegEstates</h1>
    <p class="lead">Prices, layout plans, site visits or a video walkthrough: send a message, call or WhatsApp us.</p>
  </div>
</section>
<?= view('partials/enquire_block', ['form_id' => 'contact', 'eyebrow' => 'Send an enquiry', 'heading' => 'How can we help?']) ?>
<?php if (setting('office_address') || setting('email')): ?>
<section class="section section-tight">
  <div class="wrap contact-details">
    <?php if (setting('office_address')): ?><div><p class="eyebrow">Office</p><p><?= nl2br(h(setting('office_address'))) ?></p></div><?php endif ?>
    <?php if (setting('email')): ?><div><p class="eyebrow">E-mail</p><p><a href="mailto:<?= h(setting('email')) ?>"><?= h(setting('email')) ?></a></p></div><?php endif ?>
  </div>
</section>
<?php endif ?>
