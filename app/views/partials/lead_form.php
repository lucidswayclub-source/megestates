<?php
// The enquiry form. Used on property pages (with $property), and as a general
// form elsewhere. Ad click IDs and UTM tags ride along in hidden fields.
$property = $property ?? null;
$defaults = $defaults ?? [];
$formId = $form_id ?? 'enquiry';
start_session();
$old = $_SESSION['form_old'] ?? [];
$val = fn ($k, $d = '') => (string) ($old[$k] ?? $d);
$interest = $val('interest', $defaults['interest'] ?? 'price');
$cc = $val('country_code', '+91');
$agentSlug = $val('agent', (string) ($_GET['agent'] ?? ''));
$agentSlug = preg_match('/^[a-z0-9-]{1,80}$/', $agentSlug) ? $agentSlug : (isset($agents[0]['slug']) ? (string) $agents[0]['slug'] : '');
$track = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];
$self = '/' . ltrim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(BASE)), '/');
?>
<form class="leadform" method="post" action="<?= url('/enquire') ?>" data-leadform>
  <input type="hidden" name="property" value="<?= h($property['slug'] ?? '') ?>">
  <input type="hidden" name="agent" value="<?= h($agentSlug) ?>">
  <input type="hidden" name="form" value="<?= h($formId) ?>">
  <input type="hidden" name="page" value="<?= h($self) ?>">
  <input type="hidden" name="stamp" value="<?= h(form_stamp()) ?>">
  <input type="hidden" name="referrer" value="">
  <?php foreach ($track as $t): ?><input type="hidden" name="<?= $t ?>" value="<?= h(mb_substr($val($t, (string) ($_GET[$t] ?? '')), 0, 200)) ?>"><?php endforeach ?>
  <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

  <fieldset class="chips-field">
    <legend>I'd like</legend>
    <div class="chips">
      <?php foreach (INTERESTS as $k => $label): ?>
        <label class="chip"><input type="radio" name="interest" value="<?= $k ?>"<?= $interest === $k ? ' checked' : '' ?>><span><?= h($label) ?></span></label>
      <?php endforeach ?>
    </div>
  </fieldset>

  <label class="field"><span>Your name</span>
    <input type="text" name="name" required minlength="2" maxlength="80" autocomplete="name" value="<?= h($val('name')) ?>" placeholder="Full name">
  </label>

  <div class="field"><span id="<?= h($formId) ?>-phone-l">Mobile / WhatsApp number</span>
    <div class="phone-row">
      <select name="country_code" aria-label="Country code" data-cc>
        <?php foreach (COUNTRY_CODES as $code => $label): ?>
          <option value="<?= h($code) ?>"<?= $cc === $code ? ' selected' : '' ?>><?= h($code === '+other' ? 'Other' : $code) ?></option>
        <?php endforeach ?>
      </select>
      <input type="tel" name="phone" required inputmode="tel" autocomplete="tel-national" maxlength="20" aria-labelledby="<?= h($formId) ?>-phone-l" value="<?= h($val('phone')) ?>" placeholder="98765 43210">
    </div>
  </div>

  <details class="more-fields"<?= $val('email') || $val('message') ? ' open' : '' ?>>
    <summary>Add e-mail or a message (optional)</summary>
    <label class="field"><span>E-mail</span>
      <input type="email" name="email" autocomplete="email" maxlength="120" value="<?= h($val('email')) ?>" placeholder="you@example.com">
    </label>
    <label class="field"><span>Message</span>
      <textarea name="message" rows="3" maxlength="1000" placeholder="Plot size, budget, best time to call…"><?= h($val('message')) ?></textarea>
    </label>
  </details>

  <label class="check"><input type="checkbox" name="is_nri" value="1"<?= ($val('is_nri') || ($defaults['nri'] ?? false)) ? ' checked' : '' ?>><span>I live outside India</span></label>

  <button class="btn btn-gold btn-block" type="submit"><?= h($button ?? ($property ? 'Get price & layout plan' : 'Send enquiry')) ?></button>
  <p class="form-fine">We'll call or WhatsApp you, usually the same day. No spam.</p>
</form>
