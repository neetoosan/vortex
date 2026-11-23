<?php
/* page frame: top bar, navigation, flash message */
declare(strict_types=1);

function page_start(string $title, string $active = ''): void {
    $u = current_user();
    $f = flash();
    $nav = ['index.php' => 'Board', 'orders.php' => 'Orders', 'customers.php' => 'Customers', 'stats.php' => 'Numbers'];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0b0b0c">
<title><?= h($title) ?> · Vortex CRM</title>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/crm.css?v=<?= h(ASSET_V) ?>">
</head>
<body>
<?php if ($u): ?>
<header class="top">
  <a class="brand" href="index.php"><span class="brand__mark">V</span><span>Vortex <b>CRM</b></span></a>
  <nav class="nav" aria-label="Main">
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?= $href ?>"<?= $active === $href ? ' class="is-on" aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="btn btn--red top__new" href="new.php"><span aria-hidden="true">+</span> New order</a>
  <details class="me">
    <summary aria-label="Account"><?= h(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></summary>
    <div class="me__menu">
      <p><b><?= h($u['name']) ?></b><small><?= $u['role'] === 'owner' ? 'Owner' : 'Staff' ?></small></p>
      <?php if ($u['role'] === 'owner'): ?><a href="users.php">Team logins</a><?php endif; ?>
      <a href="account.php">Change password</a>
      <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit">Log out</button></form>
    </div>
  </details>
</header>
<?php endif; ?>
<main class="main">
<?php if ($f): ?><div class="flash flash--<?= h($f[0]) ?>" role="status"><?= h($f[1]) ?></div><?php endif; ?>
<?php
}

function page_end(): void {
    ?></main>
<script src="assets/crm.js?v=<?= h(ASSET_V) ?>" defer></script>
</body>
</html>
<?php
}

function status_pill(string $s): string { return '<span class="pill pill--' . h($s) . '">' . h(status_label($s)) . '</span>'; }
function source_tag(string $s): string { return '<span class="src src--' . h($s) . '">' . h(source_label($s)) . '</span>'; }

/* <select> / radio helpers */
function options(array $list, string $current, bool $assoc = false, string $blank = ''): string {
    $out = $blank !== '' ? '<option value="">' . h($blank) . '</option>' : '';
    foreach ($list as $k => $v) {
        $value = $assoc ? (string)$k : (string)$v;
        $out .= '<option value="' . h($value) . '"' . ($value === $current ? ' selected' : '') . '>' . h($v) . '</option>';
    }
    return $out;
}

/* the car + job fields, shared by "New order" and "Edit order" */
function order_fields(array $o): void {
    $picked = $o['services'] === '' ? [] : explode(' + ', $o['services']);
    $extra = array_diff($picked, SERVICES);
    ?>
<fieldset class="box">
  <legend>The job</legend>
  <div class="checks">
    <?php foreach (array_merge(SERVICES, $extra) as $s): ?>
    <label class="check"><input type="checkbox" name="services[]" value="<?= h($s) ?>"<?= in_array($s, $picked, true) ? ' checked' : '' ?>><span><?= h($s) ?></span></label>
    <?php endforeach; ?>
  </div>
  <div class="grid3">
    <label>Make<input name="make" value="<?= h($o['make']) ?>" placeholder="Toyota" list="makes"></label>
    <label>Model<input name="model" value="<?= h($o['model']) ?>" placeholder="Camry"></label>
    <label>Year<input name="year" value="<?= h($o['year']) ?>" inputmode="numeric" maxlength="10" placeholder="2021"></label>
    <label>Body<select name="body"><?= options(BODIES, $o['body'], false, '—') ?></select></label>
    <label>Finish<select name="finish"><?= options(FINISHES, $o['finish'], false, '—') ?></select></label>
    <label>Coverage<select name="coverage"><?= options(COVERAGES, $o['coverage'], false, '—') ?></select></label>
    <label class="span2">Colour<input name="colour" value="<?= h($o['colour']) ?>" placeholder="Satin black, Nardo grey…"></label>
    <label>Contact by<select name="contact_by"><?= options(['WhatsApp', 'Call', 'Email'], $o['contact_by'], false, '—') ?></select></label>
  </div>
  <datalist id="makes"><?php foreach (['Toyota', 'Lexus', 'Mercedes-Benz', 'BMW', 'Range Rover', 'Honda', 'Hyundai', 'Kia', 'Ford', 'Audi', 'Porsche', 'Tesla'] as $m): ?><option value="<?= $m ?>"><?php endforeach; ?></datalist>
</fieldset>

<fieldset class="box">
  <legend>Money &amp; dates</legend>
  <div class="grid3">
    <label>Price (₦)<input name="price" value="<?= $o['price'] !== null ? h((float)$o['price'] == (int)$o['price'] ? (int)$o['price'] : $o['price']) : '' ?>" inputmode="decimal" placeholder="0"></label>
    <label>Deposit paid (₦)<input name="deposit" value="<?= $o['deposit'] !== null ? h((float)$o['deposit'] == (int)$o['deposit'] ? (int)$o['deposit'] : $o['deposit']) : '' ?>" inputmode="decimal" placeholder="0"></label>
    <label>Booked for<input type="date" name="booked_for" value="<?= h($o['booked_for'] ?? '') ?>"></label>
    <label>Customer’s preferred date<input type="date" name="preferred_date" value="<?= h($o['preferred_date'] ?? '') ?>"></label>
    <label>Preferred time<select name="preferred_time"><?= options(TIMES, $o['preferred_time'], false, '—') ?></select></label>
  </div>
  <label>What the customer said<textarea name="customer_notes" rows="4" placeholder="Paste the WhatsApp message here, or note what they asked for"><?= h($o['customer_notes'] ?? '') ?></textarea></label>
</fieldset>
<?php
}

function blank_order(): array {
    $o = array_fill_keys(ORDER_FIELDS, '');
    foreach (['price', 'deposit', 'booked_for', 'preferred_date'] as $k) $o[$k] = null;
    return $o;
}
