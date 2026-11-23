<?php
/* =========================================================
   VORTEX CRM — shared setup for every page
   config, database, session, security helpers, login
   ========================================================= */
declare(strict_types=1);

const APP_DIR = __DIR__;
define('ROOT_DIR', dirname(__DIR__));
define('STORAGE_DIR', ROOT_DIR . '/storage');

$configFile = APP_DIR . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('CRM is not configured yet (app/config.php is missing).');
}
$CONFIG = require $configFile;

date_default_timezone_set($CONFIG['timezone'] ?? 'Africa/Lagos');
ini_set('display_errors', !empty($CONFIG['debug']) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_DIR . '/php-errors.log');
error_reporting(E_ALL);

foreach ([STORAGE_DIR, STORAGE_DIR . '/uploads', STORAGE_DIR . '/sessions'] as $dir) {
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
}

const ASSET_V = '1';
require APP_DIR . '/data.php';
require APP_DIR . '/layout.php';

/* ---------- database ---------- */
function db(): PDO {
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $c = $CONFIG['db'];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['path']);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $pdo = new PDO(
            "mysql:host={$c['host']};port=" . ($c['port'] ?? 3306) . ";dbname={$c['name']};charset=utf8mb4",
            $c['user'], $c['pass']
        );
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    migrate($pdo);
    return $pdo;
}
function is_sqlite(): bool { global $CONFIG; return ($CONFIG['db']['driver'] ?? 'mysql') === 'sqlite'; }

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function one(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r ?: null; }
function all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function val(string $sql, array $params = []) { $r = q($sql, $params)->fetchColumn(); return $r === false ? null : $r; }
function now(): string { return date('Y-m-d H:i:s'); }

/* tables are created on first use, and new columns added here later */
function migrate(PDO $pdo): void {
    $sqlite = is_sqlite();
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $ref = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
    $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $exists = $sqlite
        ? $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='meta'")->fetchColumn()
        : $pdo->query("SHOW TABLES LIKE 'meta'")->fetchColumn();
    $version = $exists ? (int)$pdo->query("SELECT v FROM meta WHERE k='schema'")->fetchColumn() : 0;
    if ($version >= 1) return;

    $pdo->exec("CREATE TABLE IF NOT EXISTS meta (k VARCHAR(40) PRIMARY KEY, v VARCHAR(255))$tail");
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $id, name VARCHAR(80) NOT NULL, email VARCHAR(160) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'staff',
        active SMALLINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, last_login_at DATETIME NULL)$tail");
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id $id, name VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL DEFAULT '', phone_norm VARCHAR(20) NOT NULL DEFAULT '',
        email VARCHAR(160) NOT NULL DEFAULT '', notes TEXT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)$tail");
    try { $pdo->exec("CREATE INDEX idx_customers_phone ON customers (phone_norm)"); } catch (PDOException $e) { /* already there */ }
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id $id, customer_id $ref NOT NULL, source VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'new',
        services VARCHAR(255) NOT NULL DEFAULT '', make VARCHAR(80) NOT NULL DEFAULT '', model VARCHAR(80) NOT NULL DEFAULT '',
        year VARCHAR(10) NOT NULL DEFAULT '', body VARCHAR(30) NOT NULL DEFAULT '', finish VARCHAR(40) NOT NULL DEFAULT '',
        colour VARCHAR(80) NOT NULL DEFAULT '', coverage VARCHAR(30) NOT NULL DEFAULT '',
        preferred_date DATE NULL, preferred_time VARCHAR(20) NOT NULL DEFAULT '', contact_by VARCHAR(20) NOT NULL DEFAULT '',
        customer_notes TEXT NULL, price DECIMAL(14,2) NULL, deposit DECIMAL(14,2) NULL, booked_for DATE NULL,
        created_by $ref NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, status_at DATETIME NOT NULL,
        completed_at DATETIME NULL)$tail");
    try { $pdo->exec("CREATE INDEX idx_orders_status ON orders (status)"); } catch (PDOException $e) { /* already there */ }
    try { $pdo->exec("CREATE INDEX idx_orders_customer ON orders (customer_id)"); } catch (PDOException $e) { /* already there */ }
    try { $pdo->exec("CREATE INDEX idx_orders_created ON orders (created_at)"); } catch (PDOException $e) { /* already there */ }
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_events (
        id $id, order_id $ref NOT NULL, user_id $ref NULL, kind VARCHAR(20) NOT NULL, body TEXT NULL, created_at DATETIME NOT NULL)$tail");
    try { $pdo->exec("CREATE INDEX idx_events_order ON order_events (order_id)"); } catch (PDOException $e) { /* already there */ }
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_photos (
        id $id, order_id $ref NOT NULL, file VARCHAR(80) NOT NULL, original_name VARCHAR(200) NOT NULL DEFAULT '',
        mime VARCHAR(40) NOT NULL, size INT NOT NULL DEFAULT 0, user_id $ref NULL, created_at DATETIME NOT NULL)$tail");
    try { $pdo->exec("CREATE INDEX idx_photos_order ON order_photos (order_id)"); } catch (PDOException $e) { /* already there */ }
    $pdo->exec("CREATE TABLE IF NOT EXISTS throttle (
        id $id, bucket VARCHAR(20) NOT NULL, ip VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL)$tail");
    try { $pdo->exec("CREATE INDEX idx_throttle ON throttle (bucket, ip, created_at)"); } catch (PDOException $e) { /* already there */ }
    try { $pdo->exec("INSERT INTO meta (k, v) VALUES ('schema', '1')"); } catch (PDOException $e) { /* another request got there first */ }
}

/* ---------- output + request helpers ---------- */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function post(string $k, string $default = ''): string { $v = $_POST[$k] ?? $default; return is_string($v) ? trim($v) : $default; }
function get(string $k, string $default = ''): string { $v = $_GET[$k] ?? $default; return is_string($v) ? trim($v) : $default; }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 64); }
function json_out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
function flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* count + record attempts: true when the limit is already reached */
function throttled(string $bucket, int $max, int $minutes, bool $record = true): bool {
    $since = date('Y-m-d H:i:s', time() - $minutes * 60);
    $n = (int)val('SELECT COUNT(*) FROM throttle WHERE bucket = ? AND ip = ? AND created_at > ?', [$bucket, client_ip(), $since]);
    if ($n >= $max) return true;
    if ($record) q('INSERT INTO throttle (bucket, ip, created_at) VALUES (?, ?, ?)', [$bucket, client_ip(), now()]);
    if (random_int(1, 50) === 1) q('DELETE FROM throttle WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    return false;
}
function clear_throttle(string $bucket): void { q('DELETE FROM throttle WHERE bucket = ? AND ip = ?', [$bucket, client_ip()]); }

/* ---------- session + login ---------- */
function start_session(): void {
    global $CONFIG;
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = empty($CONFIG['insecure_cookies']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 14));
    session_save_path(STORAGE_DIR . '/sessions');
    session_name('vwcrm');
    session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 14, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    $id = $_SESSION['uid'] ?? null;
    $user = $id ? one('SELECT * FROM users WHERE id = ? AND active = 1', [$id]) : null;
    return $user;
}
function require_login(): array {
    $u = current_user();
    if (!$u) redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    return $u;
}
function require_owner(): array {
    $u = require_login();
    if ($u['role'] !== 'owner') { http_response_code(403); exit('Only the owner can open this page.'); }
    return $u;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function check_csrf(): void {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('That upload was too big. Go back and try fewer or smaller photos at a time.');
    }
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('This form expired. Go back, refresh the page and try again.');
    }
}

/* security headers on every page */
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
