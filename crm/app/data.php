<?php
/* =========================================================
   VORTEX CRM — the shop's lists (stages, sources, services)
   and the shared order / customer helpers
   ========================================================= */
declare(strict_types=1);

/* order stages, in board order. 'lost' is kept off the board */
const STATUSES = [
    'new'     => 'New',
    'quoted'  => 'Quoted',
    'deposit' => 'Deposit paid',
    'booked'  => 'Booked',
    'in_bay'  => 'In the bay',
    'done'    => 'Done',
    'lost'    => 'Lost',
];
const BOARD_STATUSES = ['new', 'quoted', 'deposit', 'booked', 'in_bay', 'done'];

const SOURCES = [
    'website'   => 'Website',
    'whatsapp'  => 'WhatsApp',
    'instagram' => 'Instagram',
    'phone'     => 'Phone call',
    'walk_in'   => 'Walk-in',
    'referral'  => 'Referral',
    'other'     => 'Other',
];

/* same choices as the booking form on the website (book.html) */
const SERVICES = ['Colour Change Wrap', 'Paint Protection Film (PPF)', 'Partial Wrap / Two-Tone', 'Chrome Delete & Trim', 'Not sure yet — advise me'];
const FINISHES = ['Gloss', 'Satin', 'Matte', 'Metallic', 'Chrome', 'Clear (PPF)', 'Advise me'];
const BODIES = ['Sedan', 'Coupé', 'SUV', 'Hatchback', 'Pickup', 'Other'];
const COVERAGES = ['Full car', 'Partial', 'Not sure'];
const TIMES = ['Morning', 'Afternoon'];

function status_label(string $s): string { return STATUSES[$s] ?? ucfirst($s); }
function source_label(string $s): string { return SOURCES[$s] ?? ucfirst($s); }
function order_ref(array|int $o): string { return 'VW-' . str_pad((string)(is_array($o) ? $o['id'] : $o), 4, '0', STR_PAD_LEFT); }
function money($n): string { return $n === null || $n === '' ? '—' : '₦' . number_format((float)$n, 0); }
function car_name(array $o): string { return trim(implode(' ', array_filter([$o['year'] ?? '', $o['make'] ?? '', $o['model'] ?? '']))) ?: 'Car not given'; }
function nice_date(?string $d, bool $withTime = false): string {
    if (!$d) return '';
    $t = strtotime($d);
    return $t ? date($withTime ? 'j M Y, g:ia' : 'j M Y', $t) : '';
}
function ago(string $d): string {
    $s = time() - strtotime($d);
    if ($s < 60) return 'just now';
    if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400) return floor($s / 3600) . ' h ago';
    if ($s < 86400 * 7) return floor($s / 86400) . ' d ago';
    return nice_date($d);
}

/* phone numbers: keep what was typed, match on the digits (Nigerian numbers → 234…) */
function phone_norm(string $p): string {
    $d = preg_replace('/\D+/', '', $p) ?? '';
    if (str_starts_with($d, '00')) $d = substr($d, 2);
    if (strlen($d) === 11 && $d[0] === '0') $d = '234' . substr($d, 1);
    if (strlen($d) === 10 && in_array($d[0], ['7', '8', '9'], true)) $d = '234' . $d;
    return substr($d, 0, 20);
}
/* digits to look for when someone searches part of a number: 0806 111… and +234 806 111… both become 806111… */
function phone_search(string $s): string {
    $d = preg_replace('/\D+/', '', $s) ?? '';
    if (str_starts_with($d, '234')) $d = substr($d, 3);
    return ltrim($d, '0');
}
function wa_link(string $phone, string $text = ''): string {
    $n = phone_norm($phone);
    return $n ? 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '') : '';
}
function clip(string $s, int $max): string { return mb_substr(trim($s), 0, $max); }
function money_in(string $s): ?string {
    $s = preg_replace('/[^\d.]/', '', $s) ?? '';
    return $s === '' ? null : number_format((float)$s, 2, '.', '');
}
function date_in(string $s): ?string {
    if ($s === '') return null;
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s ? $s : null;
}

/* find a customer by phone number, or add a new one */
function find_or_create_customer(string $name, string $phone, string $email = ''): int {
    $norm = phone_norm($phone);
    if ($norm !== '') {
        $c = one('SELECT * FROM customers WHERE phone_norm = ? ORDER BY id LIMIT 1', [$norm]);
        if ($c) {
            $set = [];
            if ($email !== '' && $c['email'] === '') $set['email'] = $email;
            if ($name !== '' && ($c['name'] === '' || $c['name'] === 'Unknown')) $set['name'] = $name;
            if ($set) {
                $cols = implode(', ', array_map(fn($k) => "$k = ?", array_keys($set)));
                q("UPDATE customers SET $cols, updated_at = ? WHERE id = ?", [...array_values($set), now(), $c['id']]);
            }
            return (int)$c['id'];
        }
    }
    q('INSERT INTO customers (name, phone, phone_norm, email, notes, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$name !== '' ? $name : 'Unknown', $phone, $norm, $email, '', now(), now()]);
    return (int)db()->lastInsertId();
}

/* the order fields a form or the website can set */
const ORDER_FIELDS = ['services', 'make', 'model', 'year', 'body', 'finish', 'colour', 'coverage', 'preferred_date',
    'preferred_time', 'contact_by', 'customer_notes', 'price', 'deposit', 'booked_for'];

function clean_order_input(array $in): array {
    $services = $in['services'] ?? [];
    if (is_string($services)) $services = $services === '' ? [] : explode(' + ', $services);
    $services = array_values(array_filter(array_map(fn($s) => clip((string)$s, 60), (array)$services)));
    return [
        'services'       => clip(implode(' + ', $services), 255),
        'make'           => clip((string)($in['make'] ?? ''), 80),
        'model'          => clip((string)($in['model'] ?? ''), 80),
        'year'           => clip((string)($in['year'] ?? ''), 10),
        'body'           => clip((string)($in['body'] ?? ''), 30),
        'finish'         => clip((string)($in['finish'] ?? ''), 40),
        'colour'         => clip((string)($in['colour'] ?? ''), 80),
        'coverage'       => clip((string)($in['coverage'] ?? ''), 30),
        'preferred_date' => date_in((string)($in['preferred_date'] ?? '')),
        'preferred_time' => clip((string)($in['preferred_time'] ?? ''), 20),
        'contact_by'     => clip((string)($in['contact_by'] ?? ''), 20),
        'customer_notes' => clip((string)($in['customer_notes'] ?? ''), 4000),
        'price'          => money_in((string)($in['price'] ?? '')),
        'deposit'        => money_in((string)($in['deposit'] ?? '')),
        'booked_for'     => date_in((string)($in['booked_for'] ?? '')),
    ];
}

function create_order(int $customerId, string $source, array $fields, ?int $userId, string $status = 'new'): int {
    $f = clean_order_input($fields);
    if (!isset(SOURCES[$source])) $source = 'other';
    if (!isset(STATUSES[$status])) $status = 'new';
    $cols = ORDER_FIELDS;
    $sql = 'INSERT INTO orders (customer_id, source, status, ' . implode(', ', $cols) . ', created_by, created_at, updated_at, status_at, completed_at) VALUES ('
        . implode(', ', array_fill(0, count($cols) + 8, '?')) . ')';
    $t = now();
    q($sql, [$customerId, $source, $status, ...array_map(fn($c) => $f[$c], $cols), $userId, $t, $t, $t, $status === 'done' ? $t : null]);
    $id = (int)db()->lastInsertId();
    log_event($id, $userId, 'created', 'Order added from ' . source_label($source));
    return $id;
}

function set_status(int $orderId, string $status, ?int $userId): bool {
    if (!isset(STATUSES[$status])) return false;
    $o = one('SELECT id, status FROM orders WHERE id = ?', [$orderId]);
    if (!$o || $o['status'] === $status) return (bool)$o;
    $t = now();
    q('UPDATE orders SET status = ?, status_at = ?, updated_at = ?, completed_at = ? WHERE id = ?',
        [$status, $t, $t, $status === 'done' ? $t : null, $orderId]);
    log_event($orderId, $userId, 'status', status_label($o['status']) . ' → ' . status_label($status));
    return true;
}

function log_event(int $orderId, ?int $userId, string $kind, string $body = ''): void {
    q('INSERT INTO order_events (order_id, user_id, kind, body, created_at) VALUES (?, ?, ?, ?, ?)', [$orderId, $userId, $kind, $body, now()]);
}

/* a friendly WhatsApp opener for an order */
function wa_greeting(array $o, array $c): string {
    $first = trim(explode(' ', trim($c['name']))[0] ?? '');
    $first = $first === 'Unknown' ? '' : $first;
    return sprintf('Hi%s, this is Vortex Wraps about your %s (%s).', $first !== '' ? ' ' . $first : '', car_name($o), order_ref($o));
}
