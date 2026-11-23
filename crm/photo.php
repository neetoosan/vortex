<?php
/* serves order photos to signed-in staff only */
require __DIR__ . '/app/bootstrap.php';
start_session();
if (!current_user()) { http_response_code(403); exit; }
session_write_close();

$p = one('SELECT file FROM order_photos WHERE id = ?', [(int)get('id')]);
$path = $p ? STORAGE_DIR . '/uploads/' . (get('t') === '1' ? 't_' : '') . basename($p['file']) : '';
if (!$p || !is_file($path)) { http_response_code(404); exit; }

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=31536000, immutable');
readfile($path);
