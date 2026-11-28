<?php
$phone = $lead['country_code'] . ' ' . $lead['phone'];
$num = $lead['country_code'] === '+other' ? $lead['phone'] : $lead['country_code'] . $lead['phone'];
$first = explode(' ', $lead['name'])[0];
$wa = wa_link($num, "Hi $first, this is MegEstates. Thank you for your enquiry" . ($lead['property'] ? ' about ' . $lead['property'] : '') . '.');
$rows = [
    'Received' => date_fmt($lead['created_at'], 'j M Y, H:i'),
    'Property' => $lead['property'] ?: 'General enquiry',
    'Wants' => INTERESTS[$lead['interest']] ?? $lead['interest'],
    'Lives abroad' => $lead['is_nri'] ? 'Yes' : 'No',
    'E-mail' => $lead['email'],
    'Message' => $lead['message'],
    'Form' => $lead['form'] . ($lead['page'] ? ' on ' . $lead['page'] : ''),
    'Source' => $lead['utm_source'], 'Medium' => $lead['utm_medium'], 'Campaign' => $lead['utm_campaign'],
    'Ad group / term' => $lead['utm_term'], 'Ad / content' => $lead['utm_content'],
    'Google click ID' => $lead['gclid'] ? 'Yes (Google Ads)' : '', 'Meta click ID' => $lead['fbclid'] ? 'Yes (Meta ads)' : '',
    'Came from' => $lead['referrer'],
];
?>
<p><a href="<?= url('/admin/leads') ?>">&larr; All leads</a></p>
<div class="a-head"><h1><?= h($lead['name']) ?><?= $lead['is_nri'] ? ' <span class="tag">NRI</span>' : '' ?></h1></div>
<div class="a-actions">
  <a class="a-btn" href="<?= h(tel_href($num)) ?>">Call <?= h($phone) ?></a>
  <a class="a-btn a-btn-wa" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a>
  <?php if ($lead['email']): ?><a class="a-btn a-btn-line" href="mailto:<?= h($lead['email']) ?>">E-mail</a><?php endif ?>
  <?php if ($lead['property_slug']): ?><a class="a-btn a-btn-line" href="<?= url('/properties/' . $lead['property_slug']) ?>" target="_blank" rel="noopener">View property</a><?php endif ?>
</div>
<div class="a-cols">
  <section class="a-panel">
    <h2>Details</h2>
    <dl class="a-dl"><?php foreach ($rows as $k => $v): if ($v === '' || $v === null) continue; ?><dt><?= h($k) ?></dt><dd><?= nl2br(h((string) $v)) ?></dd><?php endforeach ?></dl>
  </section>
  <section class="a-panel">
    <h2>Follow-up</h2>
    <form method="post" class="a-form">
      <?= csrf_field() ?>
      <label>Status<select name="status"><?php foreach (LEAD_STATUS as $k => $l): ?><option value="<?= $k ?>"<?= $lead['status'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach ?></select></label>
      <label>Assigned to<select name="agent_id"><option value="">Nobody yet</option><?php foreach ($team as $t): ?><option value="<?= $t['id'] ?>"<?= (int) $lead['agent_id'] === (int) $t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach ?></select></label>
      <label>Notes<textarea name="notes" rows="8" placeholder="Call notes, site visit date, budget…"><?= h($lead['notes']) ?></textarea></label>
      <button class="a-btn" type="submit">Save</button>
    </form>
  </section>
</div>
