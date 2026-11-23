<?php
/* first visit only: the owner creates their own login.
   Needs the one-time setup code from app/config.php, and stops working once a login exists. */
require __DIR__ . '/app/bootstrap.php';
start_session();

if ((int)val('SELECT COUNT(*) FROM users')) redirect('login.php');

$error = '';
$name = post('name');
$email = mb_strtolower(post('email'));
if (is_post()) {
    check_csrf();
    $pass = post('password');
    if (throttled('setup', 10, 15)) $error = 'Too many tries. Wait 15 minutes and try again.';
    elseif (empty($CONFIG['setup_code']) || !hash_equals((string)$CONFIG['setup_code'], post('code'))) $error = 'That setup code is not right.';
    elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter your name and a valid email.';
    elseif (mb_strlen($pass) < 10) $error = 'Use a password of at least 10 characters.';
    elseif ($pass !== post('password2')) $error = 'The two passwords don’t match.';
    else {
        q('INSERT INTO users (name, email, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
            [clip($name, 80), $email, password_hash($pass, PASSWORD_DEFAULT), 'owner', now()]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        flash('Welcome! Your owner login is ready.');
        redirect('index.php');
    }
}

page_start('Set up');
?>
<section class="auth">
  <div class="auth__card">
    <div class="auth__brand"><span class="brand__mark">V</span> Vortex <b>CRM</b></div>
    <h1>Create the owner login</h1>
    <p class="muted">This page only works once. After this, add staff from <em>Team logins</em>.</p>
    <?php if ($error): ?><p class="flash flash--err"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Setup code<input name="code" autocomplete="off" required></label>
      <label>Your name<input name="name" value="<?= h($name) ?>" autocomplete="name" required></label>
      <label>Email<input type="email" name="email" value="<?= h($email) ?>" autocomplete="username" required></label>
      <label>Password <small>(at least 10 characters)</small><input type="password" name="password" autocomplete="new-password" minlength="10" required></label>
      <label>Password again<input type="password" name="password2" autocomplete="new-password" minlength="10" required></label>
      <button class="btn btn--red btn--full" type="submit">Create login</button>
    </form>
  </div>
</section>
<?php page_end();
