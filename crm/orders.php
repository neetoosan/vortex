<?php
/* every order, searchable and filterable — includes lost and older finished jobs */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();

$s = clip(get('q'), 80);
$status = isset(STATUSES[get('status')]) ? get('status') : '';
$source = isset(SOURCES[get('source')]) ? get('source') : '';
$page = max(1, (int)get('p', '1'));
$per = 50;

$where = []; $args = [];
if ($s !== '') {
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s) . '%';
    $digits = phone_search($s);
    $part = implode(' OR ', array_map(fn($col) => "$col LIKE ? ESCAPE '!'", ['c.name', 'c.email', 'o.make', 'o.model', 'o.colour', 'o.services']));
    array_push($args, $like, $like, $like, $like, $like, $like);
    if (strlen($digits) >= 4) { $part .= ' OR c.phone_norm LIKE ?'; $args[] = '%' . $digits . '%'; }
    if (preg_match('/^(?:vw-?)?0*(\d+)$/i', $s, $m)) { $part .= ' OR o.id = ?'; $args[] = (int)$m[1]; }
    $where[] = "($part)";
}
if ($status !== '') { $where[] = 'o.status = ?'; $args[] = $status; }
if ($source !== '') { $where[] = 'o.source = ?'; $args[] = $source; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)val("SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id $w", $args);
$rows = all("SELECT o.*, c.name AS c_name, c.phone AS c_phone FROM orders o JOIN customers c ON c.id = o.customer_id $w
             ORDER BY o.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args);
$pages = max(1, (int)ceil($total / $per));
$qs = fn(array $extra) => '?' . http_build_query(array_filter(array_merge(['q' => $s, 'status' => $status, 'source' => $source], $extra)));

page_start('Orders', 'orders.php');
?>
<div class="head"><div><h1>All orders</h1><p class="muted"><?= $total ?> order<?= $total === 1 ? '' : 's' ?><?= $where ? ' match' : '' ?></p></div></div>

<form class="filters" method="get">
  <input type="search" name="q" value="<?= h($s) ?>" placeholder="Name, phone, car, colour or VW-0012" aria-label="Search">
  <select name="status" aria-label="Stage"><?= options(STATUSES, $status, true, 'Any stage') ?></select>
  <select name="source" aria-label="Came from"><?= options(SOURCES, $source, true, 'Any source') ?></select>
  <button class="btn btn--ghost" type="submit">Filter</button>
  <?php if ($where): ?><a class="small" href="orders.php">Clear</a><?php endif; ?>
</form>

<?php if (!$rows): ?>
<div class="empty"><p>No orders found.</p></div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Order</th><th>Customer</th><th>Car &amp; job</th><th>Stage</th><th class="num">Price</th><th>Added</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $o): ?>
  <tr data-href="order.php?id=<?= (int)$o['id'] ?>">
    <td><a href="order.php?id=<?= (int)$o['id'] ?>"><b><?= h(order_ref($o)) ?></b></a><br><?= source_tag($o['source']) ?></td>
    <td><?= h($o['c_name']) ?><br><span class="muted small"><?= h($o['c_phone']) ?></span></td>
    <td><?= h(car_name($o)) ?><br><span class="muted small"><?= h($o['services']) ?></span></td>
    <td><?= status_pill($o['status']) ?></td>
    <td class="num"><?= h(money($o['price'])) ?></td>
    <td class="small"><?= h(nice_date($o['created_at'])) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
<nav class="pager">
  <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="<?= h($qs(['p' => $page - 1])) ?>">← Newer</a><?php endif; ?>
  <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="<?= h($qs(['p' => $page + 1])) ?>">Older →</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
<?php page_end();
