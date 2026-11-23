<?php
/* board drag & drop: move an order to another stage */
require dirname(__DIR__) . '/app/bootstrap.php';
start_session();
if (!current_user()) json_out(['ok' => false, 'error' => 'login'], 401);
if (!is_post()) json_out(['ok' => false], 405);
check_csrf();

$id = (int)post('id');
$status = post('status');
if (!in_array($status, BOARD_STATUSES, true) || !set_status($id, $status, (int)current_user()['id'])) json_out(['ok' => false], 422);
json_out(['ok' => true, 'label' => status_label($status)]);
