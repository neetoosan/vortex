<?php
/* customer list: who they are, how many jobs, how much they've spent */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();

$s = clip(get('q'), 80);
$page = max(1, (int)get('p', '1'));
$per = 50;
$where = ''; $args = [];
if ($s !== '') {
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s) . '%';
    $where = "WHERE (c.name LIKE ? ESCAPE '!' OR c.email LIKE ? ESCAPE '!'";
    $args = [$like, $like];
    $digits = phone_search($s);
    if (strlen($digits) >= 4) { $where .= ' OR c.phone_norm LIKE ?'; $args[] = '%' . $digits . '%'; }
    $where .= ')';
}
$total = (int)val("SELECT COUNT(*) FROM customers c $where", $args);
$rows = all(
    "SELECT c.*, COUNT(o.id) AS n_orders,
            SUM(CASE WHEN o.status = 'done' THEN COALESCE(o.price, 0) ELSE 0 END) AS spent,
            MAX(o.created_at) AS last_order
     FROM customers c LEFT JOIN orders o ON o.customer_id = c.id $where
     GROUP BY c.id, c.name, c.phone, c.phone_norm, c.email, c.notes, c.created_at, c.updated_at
     ORDER BY COALESCE(MAX(o.created_at), c.created_at) DESC LIMIT $per OFFSET " . (($page - 1) * $per),
    $args
);
$pages = max(1, (int)ceil($total / $per));

page_start('Customers', 'customers.php');
?>
<div class="head"><div><h1>Customers</h1><p class="muted"><?= $total ?> customer<?= $total === 1 ? '' : 's' ?><?= $s !== '' ? ' match' : '' ?></p></div></div>

<form class="filters" method="get">
  <input type="search" name="q" value="<?= h($s) ?>" placeholder="Name, phone or email" aria-label="Search customers">
  <button class="btn btn--ghost" type="submit">Search</button>
  <?php if ($s !== ''): ?><a class="small" href="customers.php">Clear</a><?php endif; ?>
</form>

<?php if (!$rows): ?>
<div class="empty"><p>No customers yet. They appear here when an order comes in.</p></div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Name</th><th>Phone</th><th class="num">Orders</th><th class="num">Spent</th><th>Last order</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
  <tr data-href="customer.php?id=<?= (int)$c['id'] ?>">
    <td><a href="customer.php?id=<?= (int)$c['id'] ?>"><b><?= h($c['name']) ?></b></a><?= $c['email'] !== '' ? '<br><span class="muted small">' . h($c['email']) . '</span>' : '' ?></td>
    <td><?= h($c['phone']) ?></td>
    <td class="num"><?= (int)$c['n_orders'] ?></td>
    <td class="num"><?= (float)$c['spent'] > 0 ? h(money($c['spent'])) : '—' ?></td>
    <td class="small"><?= h($c['last_order'] ? nice_date($c['last_order']) : '—') ?></td>
    <td class="num"><?php if ($wa = wa_link($c['phone'])): ?><a class="btn btn--wa btn--sm" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
<nav class="pager">
  <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="?<?= h(http_build_query(['q' => $s, 'p' => $page - 1])) ?>">← Back</a><?php endif; ?>
  <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="?<?= h(http_build_query(['q' => $s, 'p' => $page + 1])) ?>">More →</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
<?php page_end();
