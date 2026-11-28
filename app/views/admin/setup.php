<div class="a-card">
  <h1>Set up the admin</h1>
  <p class="a-muted">Create the first administrator. You can add the rest of the team afterwards.</p>
  <?php if ($error): ?><p class="a-error"><?= h($error) ?></p><?php endif ?>
  <form method="post" class="a-form">
    <?= csrf_field() ?>
    <label>Your name<input name="name" required value="<?= h($_POST['name'] ?? '') ?>"></label>
    <label>E-mail<input type="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Password <small>(at least 10 characters)</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <button class="a-btn" type="submit">Create administrator</button>
  </form>
</div>
