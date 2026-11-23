<?php
/* simple numbers: this month, money in the pipeline, where orders come from, what people ask for */
require __DIR__ . '/app/bootstrap.php';
start_session();
$me = require_login();

$monthStart = date('Y-m-01 00:00:00');
$sixAgo = date('Y-m-01 00:00:00', strtotime('first day of -5 months'));
$ninety = date('Y-m-d H:i:s', time() - 90 * 86400);

/* small shop, small data: pull the last six months and count in PHP (same on MySQL and SQLite) */
$recent = all('SELECT id, source, status, services, colour, finish, price, deposit, created_at, completed_at FROM orders WHERE created_at >= ? OR completed_at >= ?', [$sixAgo, $sixAgo]);
$open = all("SELECT price, deposit FROM orders WHERE status IN ('new','quoted','deposit','booked','in_bay')");

$newThisMonth = 0; $doneThisMonth = 0; $revenueThisMonth = 0.0;
$months = [];
for ($i = 5; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i months")); $months[$k] = ['orders' => 0, 'revenue' => 0.0]; }
$bySource = []; $services = []; $colours = []; $won = 0; $lost = 0;

foreach ($recent as $o) {
    $created = substr($o['created_at'], 0, 7);
    if (isset($months[$created])) $months[$created]['orders']++;
    if ($o['created_at'] >= $monthStart) $newThisMonth++;
    if ($o['status'] === 'done' && $o['completed_at']) {
        $doneKey = substr($o['completed_at'], 0, 7);
        if (isset($months[$doneKey])) $months[$doneKey]['revenue'] += (float)$o['price'];
        if ($o['completed_at'] >= $monthStart) { $doneThisMonth++; $revenueThisMonth += (float)$o['price']; }
    }
    if ($o['created_at'] >= $ninety) {
        $bySource[$o['source']] = ($bySource[$o['source']] ?? 0) + 1;
        foreach (array_filter(explode(' + ', $o['services'])) as $s) $services[$s] = ($services[$s] ?? 0) + 1;
        $col = trim($o['finish'] . ' ' . $o['colour']);
        if ($o['colour'] !== '') $colours[$col] = ($colours[$col] ?? 0) + 1;
        if ($o['status'] === 'done') $won++;
        if ($o['status'] === 'lost') $lost++;
    }
}
arsort($bySource); arsort($services); arsort($colours);
$pipeline = array_sum(array_map(fn($o) => (float)$o['price'], $open));
$deposits = array_sum(array_map(fn($o) => (float)$o['deposit'], $open));
$unpriced = count(array_filter($open, fn($o) => $o['price'] === null));
$winRate = $won + $lost ? round($won / ($won + $lost) * 100) : null;
$maxOrders = max(1, ...array_column($months, 'orders'));
$maxRevenue = max(1, ...array_column($months, 'revenue'));

function bars(array $counts, int $limit = 6): void {
    if (!$counts) { echo '<p class="muted">Nothing yet.</p>'; return; }
    $max = max($counts);
    echo '<ul class="hbars">';
    foreach (array_slice($counts, 0, $limit, true) as $label => $n) {
        echo '<li><span>' . h($label) . '</span><span class="hbars__track"><i style="width:' . round($n / $max * 100) . '%"></i></span><b>' . (int)$n . '</b></li>';
    }
    echo '</ul>';
}

page_start('Numbers', 'stats.php');
?>
<div class="head"><div><h1>Numbers</h1><p class="muted"><?= h(date('F Y')) ?></p></div></div>

<div class="tiles">
  <div class="tile"><span>New orders this month</span><b><?= $newThisMonth ?></b></div>
  <div class="tile"><span>Jobs finished this month</span><b><?= $doneThisMonth ?></b></div>
  <div class="tile"><span>Earned this month</span><b><?= h(money($revenueThisMonth)) ?></b><small>from finished jobs</small></div>
  <div class="tile"><span>Open jobs worth</span><b><?= h(money($pipeline)) ?></b><small><?= count($open) ?> open<?= $unpriced ? " · $unpriced without a price" : '' ?></small></div>
  <div class="tile"><span>Deposits on open jobs</span><b><?= h(money($deposits)) ?></b></div>
  <div class="tile"><span>Won vs lost (90 days)</span><b><?= $winRate === null ? '—' : $winRate . '%' ?></b><small><?= $won ?> won · <?= $lost ?> lost</small></div>
</div>

<div class="split">
  <section class="box">
    <h2>Last 6 months</h2>
    <div class="vbars" role="img" aria-label="Orders and money earned per month">
      <?php foreach ($months as $k => $m): ?>
      <div class="vbars__col">
        <div class="vbars__pair">
          <i class="vbars__orders" style="height:<?= round($m['orders'] / $maxOrders * 100) ?>%" title="<?= $m['orders'] ?> orders"></i>
          <i class="vbars__money" style="height:<?= round($m['revenue'] / $maxRevenue * 100) ?>%" title="<?= h(money($m['revenue'])) ?>"></i>
        </div>
        <b><?= $m['orders'] ?></b>
        <small><?= h(date('M', strtotime($k . '-01'))) ?></small>
      </div>
      <?php endforeach; ?>
    </div>
    <p class="legend"><span><i class="vbars__orders"></i>Orders in</span><span><i class="vbars__money"></i>Money from finished jobs</span></p>
  </section>

  <section class="box">
    <h2>Where orders come from <span class="muted">(90 days)</span></h2>
    <?php bars(array_combine(array_map('source_label', array_keys($bySource)), array_values($bySource))); ?>
  </section>

  <section class="box">
    <h2>What people ask for <span class="muted">(90 days)</span></h2>
    <?php bars($services); ?>
  </section>

  <section class="box">
    <h2>Popular colours <span class="muted">(90 days)</span></h2>
    <?php bars($colours); ?>
  </section>
</div>
<?php page_end();
