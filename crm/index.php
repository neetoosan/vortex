<?php
/* the order board: one column per stage, drag a card to move it */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();

/* finished orders only stay on the board for 30 days */
$doneSince = date('Y-m-d H:i:s', time() - 30 * 86400);
$rows = all(
    "SELECT o.*, c.name AS c_name, c.phone AS c_phone FROM orders o JOIN customers c ON c.id = o.customer_id
     WHERE o.status IN ('new','quoted','deposit','booked','in_bay') OR (o.status = 'done' AND o.completed_at > ?)
     ORDER BY o.status_at DESC",
    [$doneSince]
);
$cols = array_fill_keys(BOARD_STATUSES, []);
foreach ($rows as $r) $cols[$r['status']][] = $r;

$newToday = (int)val('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [date('Y-m-d 00:00:00')]);
$open = count($rows) - count($cols['done']);

page_start('Board', 'index.php');
?>
<div class="head">
  <div>
    <h1>Order board</h1>
    <p class="muted"><?= $open ?> open order<?= $open === 1 ? '' : 's' ?> · <?= $newToday ?> new today</p>
  </div>
  <p class="muted head__hint">Drag a card to move it, or open it to change the stage.</p>
</div>

<div class="board" data-csrf="<?= h(csrf_token()) ?>">
  <?php foreach ($cols as $status => $list): ?>
  <section class="col" data-status="<?= h($status) ?>" aria-label="<?= h(status_label($status)) ?>">
    <header class="col__head">
      <span class="dot dot--<?= h($status) ?>"></span>
      <h2><?= h(status_label($status)) ?></h2>
      <span class="col__count"><?= count($list) ?></span>
    </header>
    <?php if ($status === 'done'): ?><p class="col__note">Last 30 days</p><?php endif; ?>
    <div class="col__cards">
      <?php foreach ($list as $o): ?>
      <article class="card" draggable="true" data-id="<?= (int)$o['id'] ?>">
        <a class="card__link" href="order.php?id=<?= (int)$o['id'] ?>">
          <span class="card__top"><span class="card__ref"><?= h(order_ref($o)) ?></span><?= source_tag($o['source']) ?></span>
          <b class="card__name"><?= h($o['c_name']) ?></b>
          <span class="card__car"><?= h(car_name($o)) ?></span>
          <?php if ($o['services'] !== ''): ?><span class="card__svc"><?= h($o['services']) ?></span><?php endif; ?>
          <span class="card__foot">
            <span><?= $o['price'] !== null ? h(money($o['price'])) : '<em>No price yet</em>' ?></span>
            <span class="muted"><?= h($o['booked_for'] ? 'Booked ' . date('j M', strtotime($o['booked_for'])) : ago($o['status_at'])) ?></span>
          </span>
        </a>
        <?php if ($wa = wa_link($o['c_phone'])): ?>
        <a class="card__wa" href="<?= h($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= h($o['c_name']) ?>" title="WhatsApp">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>
        </a>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php if (!$list): ?><p class="col__empty">Nothing here</p><?php endif; ?>
    </div>
  </section>
  <?php endforeach; ?>
</div>
<?php page_end();
