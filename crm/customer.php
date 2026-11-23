<?php
/* one customer: contact details, private notes, every order they've placed */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();

$id = (int)(get('id') ?: post('id'));
$c = $id ? one('SELECT * FROM customers WHERE id = ?', [$id]) : null;
if (!$c) { http_response_code(404); page_start('Not found'); echo '<div class="empty"><h1>Customer not found</h1><p><a href="customers.php">All customers</a></p></div>'; page_end(); exit; }
$self = 'customer.php?id=' . $id;
$error = '';

if (is_post()) {
    check_csrf();
    $name = clip(post('name'), 120); $phone = clip(post('phone'), 40); $email = clip(mb_strtolower(post('email')), 160);
    if ($name === '') $error = 'The name can’t be empty.';
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'That email address doesn’t look right.';
    else {
        q('UPDATE customers SET name = ?, phone = ?, phone_norm = ?, email = ?, notes = ?, updated_at = ? WHERE id = ?',
            [$name, $phone, phone_norm($phone), $email, clip(post('notes'), 4000), now(), $id]);
        flash('Customer saved.');
        redirect($self);
    }
    $c = array_merge($c, ['name' => $name, 'phone' => $phone, 'email' => $email, 'notes' => post('notes')]);
}

$orders = all('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC', [$id]);
$spent = array_sum(array_map(fn($o) => $o['status'] === 'done' ? (float)$o['price'] : 0, $orders));
/* balance still to collect on jobs that are open (not done, not lost) and priced */
$owed = 0.0;
foreach ($orders as $o) {
    if (!in_array($o['status'], ['done', 'lost'], true) && $o['price'] !== null) $owed += max(0, (float)$o['price'] - (float)$o['deposit']);
}
$wa = wa_link($c['phone'], 'Hi' . (($f = explode(' ', $c['name'])[0]) !== 'Unknown' ? " $f" : '') . ', this is Vortex Wraps.');

page_start($c['name'], 'customers.php');
?>
<a class="back" href="customers.php">← Customers</a>
<div class="head head--order">
  <div>
    <p class="muted">Customer since <?= h(nice_date($c['created_at'])) ?></p>
    <h1><?= h($c['name']) ?></h1>
    <p class="lede"><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?> · <?= h(money($spent)) ?> spent<?= $owed > 0 ? ' · ' . h(money($owed)) . ' still to pay on open jobs' : '' ?></p>
  </div>
  <div class="head__btns">
    <?php if ($wa): ?><a class="btn btn--wa" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
    <?php if ($c['phone'] !== ''): ?><a class="btn btn--ghost" href="tel:+<?= h(phone_norm($c['phone'])) ?>">Call</a><?php endif; ?>
    <a class="btn btn--red" href="new.php?customer=<?= $id ?>">+ New order</a>
  </div>
</div>

<div class="split">
  <section class="box">
    <h2>Orders</h2>
    <?php if (!$orders): ?><p class="muted">No orders yet.</p><?php endif; ?>
    <ul class="orders-list">
      <?php foreach ($orders as $o): ?>
      <li>
        <a href="order.php?id=<?= (int)$o['id'] ?>">
          <span><b><?= h(order_ref($o)) ?></b> · <?= h(car_name($o)) ?><br><span class="muted small"><?= h($o['services'] ?: 'No service picked') ?> · <?= h(nice_date($o['created_at'])) ?></span></span>
          <span class="orders-list__end"><?= status_pill($o['status']) ?><span class="small"><?= h(money($o['price'])) ?></span></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <form method="post" class="box form">
    <h2>Details</h2>
    <?php if ($error): ?><p class="flash flash--err"><?= h($error) ?></p><?php endif; ?>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <label>Name<input name="name" value="<?= h($c['name']) ?>" required></label>
    <label>Phone / WhatsApp<input name="phone" value="<?= h($c['phone']) ?>" inputmode="tel"></label>
    <label>Email<input type="email" name="email" value="<?= h($c['email']) ?>"></label>
    <label>Private notes<textarea name="notes" rows="4" placeholder="Preferences, how they found us, anything useful next time"><?= h($c['notes'] ?? '') ?></textarea></label>
    <div class="actions"><button class="btn btn--ghost" type="submit">Save details</button></div>
  </form>
</div>
<?php page_end();
