<div class="a-card">
  <h1>Team sign in</h1>
  <?php if ($error): ?><p class="a-error"><?= h($error) ?></p><?php endif ?>
  <form method="post" class="a-form">
    <?= csrf_field() ?>
    <label>E-mail<input type="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="a-btn" type="submit">Sign in</button>
  </form>
  <p class="a-muted small">Forgot your password? Ask an administrator to set a new one under Team.</p>
</div>
