<?php
/* one order: details, stage, money, notes, photos, history */
require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/photos.php';
start_session();
$me = require_login();
$isOwner = $me['role'] === 'owner';

$id = (int)(get('id') ?: post('id'));
$o = $id ? one('SELECT * FROM orders WHERE id = ?', [$id]) : null;
if (!$o) { http_response_code(404); page_start('Not found'); echo '<div class="empty"><h1>Order not found</h1><p><a href="index.php">Back to the board</a></p></div>'; page_end(); exit; }
$c = one('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]);
$self = 'order.php?id=' . $id;

$LABELS = ['services' => 'Services', 'make' => 'Make', 'model' => 'Model', 'year' => 'Year', 'body' => 'Body', 'finish' => 'Finish',
    'colour' => 'Colour', 'coverage' => 'Coverage', 'preferred_date' => 'Preferred date', 'preferred_time' => 'Preferred time',
    'contact_by' => 'Contact by', 'customer_notes' => 'Customer notes', 'price' => 'Price', 'deposit' => 'Deposit', 'booked_for' => 'Booked for'];

if (is_post()) {
    check_csrf();
    $uid = (int)$me['id'];
    switch (post('action')) {
        case 'status':
            set_status($id, post('status'), $uid);
            flash('Moved to ' . status_label(post('status')) . '.');
            break;

        case 'note':
            $note = clip(post('note'), 4000);
            if ($note !== '') { log_event($id, $uid, 'note', $note); q('UPDATE orders SET updated_at = ? WHERE id = ?', [now(), $id]); flash('Note added.'); }
            break;

        case 'save':
            $new = clean_order_input($_POST);
            $changed = [];
            foreach (ORDER_FIELDS as $k) {
                $a = $o[$k]; $b = $new[$k];
                if (in_array($k, ['price', 'deposit'], true)) { $same = ($a === null && $b === null) || ($a !== null && $b !== null && (float)$a === (float)$b); }
                else $same = (string)$a === (string)$b;
                if (!$same) $changed[] = $k;
            }
            if ($changed) {
                $sets = implode(', ', array_map(fn($k) => "$k = ?", $changed));
                q("UPDATE orders SET $sets, updated_at = ? WHERE id = ?", [...array_map(fn($k) => $new[$k], $changed), now(), $id]);
                $bits = array_map(function ($k) use ($o, $new, $LABELS) {
                    if (in_array($k, ['price', 'deposit'], true)) return $LABELS[$k] . ' ' . money($o[$k]) . ' → ' . money($new[$k]);
                    if (in_array($k, ['booked_for', 'preferred_date'], true)) return $LABELS[$k] . ' → ' . ($new[$k] ? nice_date($new[$k]) : 'none');
                    return $LABELS[$k];
                }, $changed);
                log_event($id, $uid, 'edit', 'Changed ' . implode(', ', $bits));
            }
            /* customer details live on the customer, shared by all their orders */
            $cn = clip(post('c_name'), 120); $cp = clip(post('c_phone'), 40); $ce = clip(mb_strtolower(post('c_email')), 160);
            if ($cn !== '' && ($cn !== $c['name'] || $cp !== $c['phone'] || $ce !== $c['email'])) {
                if ($ce === '' || filter_var($ce, FILTER_VALIDATE_EMAIL)) {
                    q('UPDATE customers SET name = ?, phone = ?, phone_norm = ?, email = ?, updated_at = ? WHERE id = ?', [$cn, $cp, phone_norm($cp), $ce, now(), $c['id']]);
                }
            }
            if (isset(SOURCES[post('source')]) && post('source') !== $o['source']) q('UPDATE orders SET source = ? WHERE id = ?', [post('source'), $id]);
            flash('Saved.');
            break;

        case 'photo':
            $files = $_FILES['photos'] ?? null;
            $errors = []; $saved = 0;
            if ($files && is_array($files['name'])) {
                foreach (array_keys($files['name']) as $i) {
                    $one = ['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                    if ($one['error'] === UPLOAD_ERR_NO_FILE) continue;
                    $err = save_photo($one, $id, $uid);
                    if ($err) $errors[] = $err; else $saved++;
                }
            } elseif (empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                $errors[] = 'Those photos are too big to upload in one go. Try fewer at a time.';
            }
            if ($saved) log_event($id, $uid, 'photo', "Added $saved photo" . ($saved === 1 ? '' : 's'));
            if ($errors) flash(($saved ? "Added $saved. " : '') . implode(' ', $errors), 'err');
            elseif ($saved) flash("Added $saved photo" . ($saved === 1 ? '' : 's') . '.');
            break;

        case 'photo_delete':
            $p = one('SELECT * FROM order_photos WHERE id = ? AND order_id = ?', [(int)post('photo'), $id]);
            if ($p && ($isOwner || (int)$p['user_id'] === $uid)) {
                q('DELETE FROM order_photos WHERE id = ?', [$p['id']]);
                delete_photo_files($p['file']);
                log_event($id, $uid, 'photo', 'Removed a photo');
                flash('Photo removed.');
            }
            break;

        case 'delete':
            if (!$isOwner) { http_response_code(403); exit('Only the owner can delete orders.'); }
            foreach (all('SELECT file FROM order_photos WHERE order_id = ?', [$id]) as $p) delete_photo_files($p['file']);
            q('DELETE FROM order_photos WHERE order_id = ?', [$id]);
            q('DELETE FROM order_events WHERE order_id = ?', [$id]);
            q('DELETE FROM orders WHERE id = ?', [$id]);
            flash('Order ' . order_ref($id) . ' deleted.');
            redirect('index.php');
    }
    redirect($self . (post('action') === 'save' ? '' : '#' . post('action')));
}

$editing = get('edit') === '1';
$photos = all('SELECT * FROM order_photos WHERE order_id = ? ORDER BY id', [$id]);
$events = all('SELECT e.*, u.name AS u_name FROM order_events e LEFT JOIN users u ON u.id = e.user_id WHERE e.order_id = ? ORDER BY e.id DESC', [$id]);
$others = all('SELECT id, status, make, model, year, created_at FROM orders WHERE customer_id = ? AND id <> ? ORDER BY id DESC LIMIT 10', [$c['id'], $id]);
$balance = $o['price'] !== null ? (float)$o['price'] - (float)($o['deposit'] ?? 0) : null;
$wa = wa_link($c['phone'], wa_greeting($o, $c));

page_start(order_ref($o) . ' · ' . $c['name']);
?>
<a class="back" href="index.php">← Board</a>
<div class="head head--order">
  <div>
    <p class="muted"><?= h(order_ref($o)) ?> · <?= source_tag($o['source']) ?> · added <?= h(nice_date($o['created_at'], true)) ?></p>
    <h1><?= h($c['name']) ?> <?= status_pill($o['status']) ?></h1>
    <p class="lede"><?= h(car_name($o)) ?><?= $o['services'] !== '' ? ' · ' . h($o['services']) : '' ?></p>
  </div>
  <div class="head__btns">
    <?php if ($wa): ?><a class="btn btn--wa" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
    <?php if ($c['phone'] !== ''): ?><a class="btn btn--ghost" href="tel:+<?= h(phone_norm($c['phone'])) ?>">Call</a><?php endif; ?>
    <?php if (!$editing): ?><a class="btn btn--ghost" href="<?= h($self) ?>&amp;edit=1">Edit</a><?php endif; ?>
  </div>
</div>

<form method="post" class="stages" aria-label="Stage">
  <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>">
  <?php foreach (STATUSES as $k => $label): ?>
  <button type="submit" name="status" value="<?= h($k) ?>" class="stage stage--<?= h($k) ?><?= $o['status'] === $k ? ' is-on' : '' ?>"<?= $o['status'] === $k ? ' aria-current="step" disabled' : '' ?>><?= h($label) ?></button>
  <?php endforeach; ?>
</form>

<?php if ($editing): ?>
<form method="post" class="form form--wide">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $id ?>">
  <fieldset class="box">
    <legend>Customer</legend>
    <div class="grid3">
      <label>Name<input name="c_name" value="<?= h($c['name']) ?>" required></label>
      <label>Phone / WhatsApp<input name="c_phone" value="<?= h($c['phone']) ?>" inputmode="tel"></label>
      <label>Email<input type="email" name="c_email" value="<?= h($c['email']) ?>"></label>
      <label>Came from<select name="source"><?= options(SOURCES, $o['source'], true) ?></select></label>
    </div>
  </fieldset>
  <?php order_fields($o); ?>
  <div class="actions"><button class="btn btn--red" type="submit">Save changes</button><a class="btn btn--ghost" href="<?= h($self) ?>">Cancel</a></div>
</form>
<?php else: ?>

<div class="split">
  <div class="stack">
    <section class="box">
      <h2>Money</h2>
      <dl class="money">
        <div><dt>Price</dt><dd><?= h(money($o['price'])) ?></dd></div>
        <div><dt>Deposit paid</dt><dd><?= h(money($o['deposit'])) ?></dd></div>
        <div><dt>Balance</dt><dd class="<?= $balance !== null && $balance > 0 ? 'owe' : '' ?>"><?= h($balance === null ? '—' : money($balance)) ?></dd></div>
      </dl>
      <?php if ($o['price'] === null): ?><p class="muted small">No price yet. <a href="<?= h($self) ?>&amp;edit=1">Add the quote</a>.</p><?php endif; ?>
    </section>

    <section class="box">
      <h2>The job</h2>
      <dl class="facts">
        <?php
        $facts = [
            'Car' => car_name($o), 'Body' => $o['body'], 'Services' => $o['services'], 'Finish' => $o['finish'], 'Colour' => $o['colour'],
            'Coverage' => $o['coverage'], 'Booked for' => nice_date($o['booked_for']),
            'Wants it' => trim(nice_date($o['preferred_date']) . ($o['preferred_time'] !== '' ? ' · ' . $o['preferred_time'] : '')),
            'Contact by' => $o['contact_by'],
        ];
        foreach ($facts as $k => $v): if ($v === '' || $v === null) continue; ?>
        <div><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php if (trim((string)$o['customer_notes']) !== ''): ?>
      <h3>What the customer said</h3>
      <p class="quote"><?= nl2br(h($o['customer_notes'])) ?></p>
      <?php endif; ?>
    </section>

    <section class="box" id="photo">
      <h2>Photos <span class="muted">(<?= count($photos) ?>)</span></h2>
      <?php if ($photos): ?>
      <div class="photos">
        <?php foreach ($photos as $p): ?>
        <figure>
          <a href="photo.php?id=<?= (int)$p['id'] ?>" target="_blank"><img src="photo.php?id=<?= (int)$p['id'] ?>&amp;t=1" alt="<?= h($p['original_name']) ?>" loading="lazy"></a>
          <?php if ($isOwner || (int)$p['user_id'] === (int)$me['id']): ?>
          <form method="post" data-confirm="Remove this photo?">
            <?= csrf_field() ?><input type="hidden" name="action" value="photo_delete"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="photo" value="<?= (int)$p['id'] ?>">
            <button type="submit" class="x" aria-label="Remove photo">×</button>
          </form>
          <?php endif; ?>
        </figure>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="upload">
        <?= csrf_field() ?><input type="hidden" name="action" value="photo"><input type="hidden" name="id" value="<?= $id ?>">
        <label class="btn btn--ghost upload__pick">Add photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple hidden data-autosubmit></label>
        <span class="muted small">Before / after shots, damage, the agreed colour. JPG, PNG or WebP.</span>
      </form>
    </section>
  </div>

  <div class="stack">
    <section class="box" id="note">
      <h2>Notes &amp; history</h2>
      <form method="post" class="note-form">
        <?= csrf_field() ?><input type="hidden" name="action" value="note"><input type="hidden" name="id" value="<?= $id ?>">
        <textarea name="note" rows="3" placeholder="Add a note: what was agreed, when they’ll pay, anything the team should know" required></textarea>
        <button class="btn btn--red" type="submit">Add note</button>
      </form>
      <ol class="log">
        <?php foreach ($events as $e): ?>
        <li class="log__<?= h($e['kind']) ?>">
          <p><?= $e['kind'] === 'note' ? nl2br(h($e['body'])) : h($e['body']) ?></p>
          <small><?= h($e['u_name'] ?? 'Website') ?> · <span title="<?= h(nice_date($e['created_at'], true)) ?>"><?= h(ago($e['created_at'])) ?></span></small>
        </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <section class="box">
      <h2>Customer</h2>
      <dl class="facts">
        <div><dt>Name</dt><dd><a href="customer.php?id=<?= (int)$c['id'] ?>"><?= h($c['name']) ?></a></dd></div>
        <?php if ($c['phone'] !== ''): ?><div><dt>Phone</dt><dd><a href="tel:+<?= h(phone_norm($c['phone'])) ?>"><?= h($c['phone']) ?></a></dd></div><?php endif; ?>
        <?php if ($c['email'] !== ''): ?><div><dt>Email</dt><dd><a href="mailto:<?= h($c['email']) ?>"><?= h($c['email']) ?></a></dd></div><?php endif; ?>
      </dl>
      <?php if ($others): ?>
      <h3>Other orders</h3>
      <ul class="mini">
        <?php foreach ($others as $x): ?><li><a href="order.php?id=<?= (int)$x['id'] ?>"><?= h(order_ref($x)) ?> · <?= h(car_name($x)) ?></a> <?= status_pill($x['status']) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <p><a class="btn btn--ghost btn--sm" href="new.php?customer=<?= (int)$c['id'] ?>">+ Another order for <?= h(explode(' ', $c['name'])[0]) ?></a></p>
    </section>

    <?php if ($isOwner): ?>
    <form method="post" class="danger" data-confirm="Delete <?= h(order_ref($o)) ?> and its photos for good? This can’t be undone.">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
      <button type="submit" class="link-danger">Delete this order</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php page_end();
