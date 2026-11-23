<?php
/* the website's quote form posts here (as text/plain JSON, so no CORS preflight is needed).
   Public on purpose: no login. Guarded by origin check, size cap, rate limit, honeypot and field caps. */
require dirname(__DIR__) . '/app/bootstrap.php';

$allowed = $CONFIG['site_origins'] ?? ['https://vortexwrap.org', 'https://www.vortexwrap.org'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowed, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit;
}
if (!is_post()) json_out(['ok' => false, 'error' => 'method'], 405);
if ($origin !== '' && !in_array($origin, $allowed, true)) json_out(['ok' => false, 'error' => 'origin'], 403);

$raw = file_get_contents('php://input', false, null, 0, 20001);
if ($raw === false || strlen($raw) > 20000) json_out(['ok' => false, 'error' => 'size'], 413);
$in = json_decode($raw, true, 8, JSON_INVALID_UTF8_SUBSTITUTE);
if (!is_array($in)) json_out(['ok' => false, 'error' => 'json'], 400);

/* bots fill every field; people never see this one */
if (!empty($in['hp'])) json_out(['ok' => true]);

$str = fn($k, $max = 200) => is_scalar($in[$k] ?? null) ? clip((string)$in[$k], $max) : '';
$name = $str('name', 120);
$phone = $str('phone', 40);
$email = mb_strtolower($str('email', 160));
if ($name === '' || strlen(phone_norm($phone)) < 7) json_out(['ok' => false, 'error' => 'name_phone'], 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';

if (throttled('web', 6, 10)) json_out(['ok' => false, 'error' => 'slow_down'], 429);

$services = array_values(array_filter(array_map(fn($s) => is_scalar($s) ? clip((string)$s, 60) : '', array_slice((array)($in['service'] ?? []), 0, 8))));
$fields = [
    'services' => $services,
    'make' => $str('make', 80), 'model' => $str('model', 80), 'year' => $str('year', 10), 'body' => $str('body', 30),
    'finish' => $str('finish', 40), 'colour' => $str('colourOther', 80) ?: $str('colour', 80), 'coverage' => $str('coverage', 30),
    'preferred_date' => $str('date', 10), 'preferred_time' => $str('time', 20), 'contact_by' => $str('contactBy', 20),
    'customer_notes' => $str('notes', 4000),
];

/* the same person pressing WhatsApp and then Email shouldn't make two orders */
$norm = phone_norm($phone);
$recent = one(
    "SELECT o.id FROM orders o JOIN customers c ON c.id = o.customer_id
     WHERE c.phone_norm = ? AND o.source = 'website' AND o.make = ? AND o.model = ? AND o.created_at > ? ORDER BY o.id DESC LIMIT 1",
    [$norm, $fields['make'], $fields['model'], date('Y-m-d H:i:s', time() - 30 * 60)]
);
if ($recent) {
    $via = $str('via', 20);
    if ($via !== '') log_event((int)$recent['id'], null, 'web', 'Sent again by ' . $via);
    json_out(['ok' => true, 'ref' => order_ref((int)$recent['id']), 'repeat' => true]);
}

$customerId = find_or_create_customer($name, $phone, $email);
$id = create_order($customerId, 'website', $fields, null);
$via = $str('via', 20);
if ($via !== '') log_event($id, null, 'web', 'Customer chose to send it by ' . $via);
json_out(['ok' => true, 'ref' => order_ref($id)]);
