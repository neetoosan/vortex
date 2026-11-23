<?php
/* change your own password */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();
$error = '';

if (is_post()) {
    check_csrf();
    $new = post('password');
    if (throttled('account', 10, 15)) $error = 'Too many tries. Wait 15 minutes and try again.';
    elseif (!password_verify(post('current'), $me['password_hash'])) $error = 'Your current password isn’t right.';
    elseif (mb_strlen($new) < 10) $error = 'Use a new password of at least 10 characters.';
    elseif ($new !== post('password2')) $error = 'The two new passwords don’t match.';
    else {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        flash('Password changed.');
        redirect('index.php');
    }
}

page_start('Change password');
?>
<div class="head"><div><h1>Change password</h1><p class="muted"><?= h($me['name']) ?> · <?= h($me['email']) ?></p></div></div>
<?php if ($error): ?><p class="flash flash--err"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="box form form--narrow">
  <?= csrf_field() ?>
  <input type="email" value="<?= h($me['email']) ?>" autocomplete="username" hidden readonly>
  <label>Current password<input type="password" name="current" autocomplete="current-password" required></label>
  <label>New password <small>(at least 10 characters)</small><input type="password" name="password" autocomplete="new-password" minlength="10" required></label>
  <label>New password again<input type="password" name="password2" autocomplete="new-password" minlength="10" required></label>
  <div class="actions"><button class="btn btn--red" type="submit">Change password</button></div>
</form>
<?php page_end();
