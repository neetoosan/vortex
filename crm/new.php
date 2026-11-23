<?php
/* add an order by hand: WhatsApp chats, calls, Instagram DMs, walk-ins */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();

$customer = null;
if (($cid = (int)get('customer')) > 0) $customer = one('SELECT * FROM customers WHERE id = ?', [$cid]);

$o = blank_order();
$f = ['name' => $customer['name'] ?? '', 'phone' => $customer['phone'] ?? '', 'email' => $customer['email'] ?? '', 'source' => 'whatsapp', 'status' => 'new'];
$error = '';

if (is_post()) {
    check_csrf();
    $f = ['name' => clip(post('name'), 120), 'phone' => clip(post('phone'), 40), 'email' => clip(mb_strtolower(post('email')), 160),
          'source' => post('source'), 'status' => post('status')];
    $o = array_merge($o, clean_order_input($_POST));
    if ($f['phone'] === '' && $f['name'] === '') $error = 'Add at least the customer’s name or phone number.';
    elseif ($f['phone'] !== '' && strlen(phone_norm($f['phone'])) < 7) $error = 'That phone number looks too short.';
    elseif ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $error = 'That email address doesn’t look right.';
    else {
        $custId = find_or_create_customer($f['name'], $f['phone'], $f['email']);
        $id = create_order($custId, $f['source'], $_POST, (int)$me['id'], $f['status']);
        flash('Order ' . order_ref($id) . ' added.');
        redirect('order.php?id=' . $id);
    }
}

page_start('New order', 'new.php');
?>
<div class="head"><div><h1>New order</h1><p class="muted">For orders from WhatsApp, calls, Instagram or walk-ins. Website orders arrive by themselves.</p></div></div>
<?php if ($error): ?><p class="flash flash--err"><?= h($error) ?></p><?php endif; ?>

<form method="post" class="form form--wide">
  <?= csrf_field() ?>
  <fieldset class="box">
    <legend>Customer</legend>
    <div class="grid3">
      <label>Phone / WhatsApp<input name="phone" value="<?= h($f['phone']) ?>" inputmode="tel" placeholder="0806 555 5086" autofocus data-lookup></label>
      <label>Name<input name="name" value="<?= h($f['name']) ?>" autocomplete="off"></label>
      <label>Email (optional)<input type="email" name="email" value="<?= h($f['email']) ?>" autocomplete="off"></label>
    </div>
    <p class="muted small" id="lookupNote" hidden></p>
    <div class="grid3">
      <label>Came from<select name="source"><?= options(SOURCES, $f['source'], true) ?></select></label>
      <label>Stage<select name="status"><?= options(STATUSES, $f['status'], true) ?></select></label>
    </div>
  </fieldset>
  <?php order_fields($o); ?>
  <div class="actions"><button class="btn btn--red" type="submit">Save order</button><a class="btn btn--ghost" href="index.php">Cancel</a></div>
</form>
<?php page_end();
