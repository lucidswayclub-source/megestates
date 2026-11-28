<?php
$wa = $contact['whatsapp'];
$waText = 'Hi, I just sent an enquiry' . ($p ? ' about ' . $p['title'] : '') . ' on the MegEstates website. My name is ' . ($conv['name'] ?? '') . '.';
?>
<section class="thanks-wrap">
  <div class="wrap thanks">
    <div class="thanks-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg></div>
    <h1 class="h1">Thank you<?= $conv ? ', ' . h(explode(' ', $conv['name'])[0]) : '' ?>.</h1>
    <p class="lead">We've received your enquiry<?= $p ? ' about <b>' . h($p['title']) . '</b>' : '' ?>. Our team will call or WhatsApp you shortly<?= $agent ? ' &ndash; ' . h($agent['name']) . ' will be in touch' : '' ?>.</p>
    <?php if ($wa): ?>
      <p class="thanks-fast">Want it faster? Message us now:</p>
      <p><a class="btn btn-wa btn-lg" href="<?= h(wa_link($wa, $waText)) ?>" target="_blank" rel="noopener" data-track="whatsapp">Continue on WhatsApp</a></p>
    <?php endif ?>
    <p class="thanks-links">
      <?php if ($p): ?><a class="link-arrow" href="<?= url('/properties/' . $p['slug']) ?>">Back to <?= h($p['title']) ?></a><?php endif ?>
      <a class="link-arrow" href="<?= url('/properties') ?>">Browse more properties</a>
    </p>
  </div>
</section>
<?php if ($conv): ?>
<script>
window.MEG_CONVERSION = <?= json_encode(['id' => $conv['id'], 'property' => $conv['property'], 'interest' => $conv['interest']], JSON_HEX_TAG) ?>;
</script>
<?php endif ?>
