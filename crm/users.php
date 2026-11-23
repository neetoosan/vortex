<?php
/* owner only: add staff logins, switch them off, reset passwords */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_owner();
$error = '';
$shown = null; /* a new temporary password, shown once */

if (is_post()) {
    check_csrf();
    $action = post('action');
    if ($action === 'add') {
        $name = clip(post('name'), 80); $email = mb_strtolower(clip(post('email'), 160));
        $role = post('role') === 'owner' ? 'owner' : 'staff';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a name and a valid email.';
        elseif (one('SELECT id FROM users WHERE email = ?', [$email])) $error = 'There is already a login for that email.';
        else {
            $temp = temp_password();
            q('INSERT INTO users (name, email, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
                [$name, $email, password_hash($temp, PASSWORD_DEFAULT), $role, now()]);
            $shown = [$name, $email, $temp];
        }
    } else {
        $u = one('SELECT * FROM users WHERE id = ?', [(int)post('user')]);
        if (!$u) $error = 'That login no longer exists.';
        elseif ((int)$u['id'] === (int)$me['id']) $error = 'Use “Change password” for your own login.';
        elseif ($action === 'reset') {
            $temp = temp_password();
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($temp, PASSWORD_DEFAULT), $u['id']]);
            $shown = [$u['name'], $u['email'], $temp];
        } elseif ($action === 'toggle') {
            q('UPDATE users SET active = ? WHERE id = ?', [$u['active'] ? 0 : 1, $u['id']]);
            flash($u['name'] . ($u['active'] ? ' can no longer log in.' : ' can log in again.'));
            redirect('users.php');
        } elseif ($action === 'role') {
            q('UPDATE users SET role = ? WHERE id = ?', [$u['role'] === 'owner' ? 'staff' : 'owner', $u['id']]);
            flash($u['name'] . ' is now ' . ($u['role'] === 'owner' ? 'staff.' : 'an owner.'));
            redirect('users.php');
        }
    }
}

function temp_password(): string {
    $abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $p = '';
    for ($i = 0; $i < 12; $i++) $p .= $abc[random_int(0, strlen($abc) - 1)];
    return substr($p, 0, 4) . '-' . substr($p, 4, 4) . '-' . substr($p, 8);
}

$users = all('SELECT * FROM users ORDER BY active DESC, role, name');
page_start('Team logins');
?>
<div class="head"><div><h1>Team logins</h1><p class="muted">Staff can see and update every order. Owners can also delete orders and manage logins.</p></div></div>
<?php if ($error): ?><p class="flash flash--err"><?= h($error) ?></p><?php endif; ?>
<?php if ($shown): ?>
<div class="box box--ok">
  <h2>Login ready for <?= h($shown[0]) ?></h2>
  <p>Send these to them privately. The password is only shown <b>this once</b>; they can change it after logging in.</p>
  <dl class="facts"><div><dt>Address</dt><dd>https://crm.vortexwrap.org</dd></div><div><dt>Email</dt><dd><?= h($shown[1]) ?></dd></div><div><dt>Password</dt><dd><code class="big"><?= h($shown[2]) ?></code></dd></div></dl>
</div>
<?php endif; ?>

<div class="split">
  <section class="box">
    <h2>Who can log in</h2>
    <ul class="people">
      <?php foreach ($users as $u): $isMe = (int)$u['id'] === (int)$me['id']; ?>
      <li class="<?= $u['active'] ? '' : 'is-off' ?>">
        <div><b><?= h($u['name']) ?><?= $isMe ? ' (you)' : '' ?></b><br><span class="muted small"><?= h($u['email']) ?> · <?= $u['role'] === 'owner' ? 'Owner' : 'Staff' ?><?= $u['active'] ? '' : ' · switched off' ?> · last in <?= h($u['last_login_at'] ? ago($u['last_login_at']) : 'never') ?></span></div>
        <?php if (!$isMe): ?>
        <div class="people__btns">
          <form method="post" data-confirm="Make a new password for <?= h($u['name']) ?>? Their old one stops working."><?= csrf_field() ?><input type="hidden" name="user" value="<?= (int)$u['id'] ?>"><button class="btn btn--ghost btn--sm" name="action" value="reset">New password</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="user" value="<?= (int)$u['id'] ?>"><button class="btn btn--ghost btn--sm" name="action" value="role"><?= $u['role'] === 'owner' ? 'Make staff' : 'Make owner' ?></button></form>
          <form method="post"<?= $u['active'] ? ' data-confirm="Switch off ' . h($u['name']) . '’s login?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="user" value="<?= (int)$u['id'] ?>"><button class="btn btn--ghost btn--sm" name="action" value="toggle"><?= $u['active'] ? 'Switch off' : 'Switch on' ?></button></form>
        </div>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <form method="post" class="box form">
    <h2>Add a login</h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <label>Name<input name="name" required autocomplete="off"></label>
    <label>Email<input type="email" name="email" required autocomplete="off"></label>
    <label>Role<select name="role"><option value="staff">Staff</option><option value="owner">Owner</option></select></label>
    <div class="actions"><button class="btn btn--red" type="submit">Create login</button></div>
    <p class="muted small">You’ll get a temporary password to send them.</p>
  </form>
</div>
<?php page_end();
