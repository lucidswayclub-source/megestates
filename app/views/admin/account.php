<div class="a-head"><h1>My account</h1></div>
<?php if ($error): ?><p class="a-error"><?= h($error) ?></p><?php endif ?>
<form method="post" class="a-form">
  <?= csrf_field() ?>
  <section class="a-panel">
    <h2>Change password</h2>
    <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
    <label>New password <small>(at least 10 characters)</small><input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
    <label>New password again<input type="password" name="confirm_password" required minlength="10" autocomplete="new-password"></label>
    <button class="a-btn" type="submit">Change password</button>
  </section>
</form>
