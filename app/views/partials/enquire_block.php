<?php
// The "talk to us" section: a short pitch, the form, and direct call/WhatsApp.
$phone = setting('phone');
$whatsapp = setting('whatsapp') ?: $phone;
?>
<section class="enquire-block" id="enquire" aria-labelledby="enquire-h">
  <div class="wrap enquire-grid">
    <div class="enquire-copy" data-reveal>
      <h2 id="enquire-h" class="h2"><?= h($heading ?? 'Tell us what you are looking for') ?></h2>
      <p class="lead"><?= h($text ?? 'Location, size and budget. We will send matching options, prices and layout plans on WhatsApp.') ?></p>
      <?php if ($phone || $whatsapp): ?>
      <div class="direct">
        <?php if ($whatsapp): ?><a class="btn btn-wa" href="<?= h(wa_link($whatsapp, 'Hi MegEstates, I would like to know about your properties.')) ?>" target="_blank" rel="noopener" data-track="whatsapp">WhatsApp us</a><?php endif ?>
        <?php if ($phone): ?><a class="btn btn-line" href="<?= h(tel_href($phone)) ?>" data-track="call">Call <?= h($phone) ?></a><?php endif ?>
      </div>
      <?php endif ?>
    </div>
    <div class="form-card" data-reveal>
      <?= view('partials/lead_form', ['form_id' => $form_id ?? 'general', 'defaults' => $defaults ?? []]) ?>
    </div>
  </div>
</section>
