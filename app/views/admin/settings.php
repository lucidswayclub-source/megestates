<div class="a-head"><h1>Settings</h1></div>
<form method="post" class="a-form">
  <?= csrf_field() ?>
  <?php foreach ($groups as $group => $fields): ?>
    <section class="a-panel">
      <h2><?= h($group) ?></h2>
      <?php foreach ($fields as $key => $def): [$label, $hint] = $def; $type = $def[2] ?? 'input'; ?>
        <label><?= h($label) ?><?= $hint ? ' <small>' . h($hint) . '</small>' : '' ?>
          <?php if ($type === 'textarea'): ?><textarea name="<?= $key ?>" rows="3"><?= h(setting($key)) ?></textarea>
          <?php else: ?><input name="<?= $key ?>" value="<?= h(setting($key)) ?>"><?php endif ?>
        </label>
      <?php endforeach ?>
    </section>
  <?php endforeach ?>
  <div class="a-savebar"><button class="a-btn" type="submit">Save settings</button></div>
</form>
