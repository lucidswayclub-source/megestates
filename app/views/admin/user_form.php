<?php $v = fn ($k, $d = '') => h((string) ($u[$k] ?? $d)); ?>
<p><a href="<?= url('/admin/team') ?>">&larr; Team</a></p>
<div class="a-head"><h1><?= h($title) ?></h1></div>
<?php if ($errors): ?><div class="a-error"><?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach ?></div><?php endif ?>
<form method="post" class="a-form">
  <?= csrf_field() ?>
  <section class="a-panel">
    <div class="a-grid">
      <label>Name *<input name="name" required value="<?= $v('name') ?>"></label>
      <label>E-mail * <small>(used to sign in, and for their lead alerts)</small><input type="email" name="email" required value="<?= $v('email') ?>"></label>
      <label>Job title <small>(shown on property pages)</small><input name="title_text" value="<?= $v('title') ?>" placeholder="Sales manager"></label>
      <label>Phone<input name="phone" value="<?= $v('phone') ?>" placeholder="+91 98765 43210"></label>
      <label>WhatsApp<input name="whatsapp" value="<?= $v('whatsapp') ?>" placeholder="same as phone if empty"></label>
      <label>Ad link name<input name="slug" value="<?= $v('slug') ?>" placeholder="made from the name"></label>
      <label>Role<select name="role"<?= $isMe ? ' disabled' : '' ?>><option value="editor">Editor</option><option value="admin"<?= ($u['role'] ?? '') === 'admin' ? ' selected' : '' ?>>Administrator</option></select></label>
      <label><?= $id ? 'New password <small>(leave empty to keep)</small>' : 'Password *' ?><input type="password" name="password" minlength="10" autocomplete="new-password"></label>
    </div>
    <?php if (!$isMe): ?><label class="a-inline"><input type="checkbox" name="active" value="1"<?= !isset($u['active']) || $u['active'] ? ' checked' : '' ?>> Can sign in</label><?php endif ?>
  </section>
  <div class="a-savebar"><button class="a-btn" type="submit">Save</button></div>
</form>
