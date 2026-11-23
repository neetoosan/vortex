<?php
require __DIR__ . '/app/bootstrap.php';
start_session();

if (!(int)val('SELECT COUNT(*) FROM users')) redirect('setup.php');
if (current_user()) redirect('index.php');

$error = '';
$email = '';
if (is_post()) {
    check_csrf();
    $email = mb_strtolower(post('email'));
    if (throttled('login', 8, 15, false)) {
        $error = 'Too many tries. Wait 15 minutes and try again.';
    } else {
        $u = one('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
        if ($u && password_verify(post('password'), $u['password_hash'])) {
            clear_throttle('login');
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash(post('password'), PASSWORD_DEFAULT), $u['id']]);
            }
            $next = get('next');
            redirect($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//') ? $next : 'index.php');
        }
        throttled('login', 8, 15);
        $error = 'That email and password don’t match.';
    }
}

page_start('Log in');
?>
<section class="auth">
  <div class="auth__card">
    <div class="auth__brand"><span class="brand__mark">V</span> Vortex <b>CRM</b></div>
    <h1>Log in</h1>
    <?php if ($error): ?><p class="flash flash--err"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Email<input type="email" name="email" value="<?= h($email) ?>" autocomplete="username" required autofocus></label>
      <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
      <button class="btn btn--red btn--full" type="submit">Log in</button>
    </form>
  </div>
</section>
<?php page_end();
