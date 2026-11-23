<?php
/* "New order" form: is this phone number already a customer? */
require dirname(__DIR__) . '/app/bootstrap.php';
start_session();
if (!current_user()) json_out(['found' => false], 401);
session_write_close();

$norm = phone_norm(get('phone'));
if (strlen($norm) < 7) json_out(['found' => false]);
$c = one('SELECT id, name, email FROM customers WHERE phone_norm = ? ORDER BY id LIMIT 1', [$norm]);
if (!$c) json_out(['found' => false]);
$n = (int)val('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$c['id']]);
json_out(['found' => true, 'id' => (int)$c['id'], 'name' => $c['name'], 'email' => $c['email'], 'orders' => $n]);
