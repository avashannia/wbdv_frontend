<?php
/*
 * CSSP account data layer.
 *
 * Everything the account page reads or writes goes through the functions in this file, so
 * if your real users / orders live somewhere else (MySQL, another table layout) you only
 * have to change the bodies of these functions, not account.php.
 *
 * By default it stores profile details, addresses and orders in a small SQLite file.
 * Keep that file outside the public web folder if you can (change CSSP_DB_FILE below).
 */
declare(strict_types=1);

/* The account page keeps its own small session (form tokens, flash messages) under a separate cookie.
   Who is logged in always comes from the shop's own login API (api/auth.php), see cssp_api_request(). */
if (session_status() === PHP_SESSION_NONE) {
    session_name('CSSPACCT');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/session_user.php';
// Show dates in Philippine time unless the server is already set to another zone.
if (date_default_timezone_get() === 'UTC') {
    date_default_timezone_set('Asia/Manila');
}

/* ---------- settings you may want to change ---------- */
const CSSP_DB_FILE = __DIR__ . '/data/account.sqlite';
const CSSP_LOGIN_URL = './products.php?auth=login';
const CSSP_SESSION_COOKIE = 'CSSPSESSID'; // the cookie your api/auth.php login sets
/* Preview mode (fake customer + sample orders). false = off (real logins only),
   true = always on, null = on automatically when running on localhost and nobody is logged in. */
const CSSP_ACCOUNT_DEMO = false;

/* ---------- small helpers ---------- */
if (!function_exists('h')) {
    function h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }
}

function cssp_money(float $n): string
{
    return '₱' . number_format($n, 2);
}

/* ---------- who is logged in ---------- */
function cssp_is_demo(): bool
{
    if (CSSP_ACCOUNT_DEMO !== null) {
        return CSSP_ACCOUNT_DEMO;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return $ip === '127.0.0.1' || $ip === '::1';
}

/**
 * Calls one of the shop's own /api/ endpoints as the current visitor (their login cookie is forwarded
 * to this same server, never anywhere else). Returns the decoded JSON, or null on any failure.
 */
function cssp_api_request(string $endpoint, array $query = []): ?array
{
    $cookie = '';
    foreach (explode(';', (string) ($_SERVER['HTTP_COOKIE'] ?? '')) as $part) {
        $part = trim($part);
        if (strncmp($part, CSSP_SESSION_COOKIE . '=', strlen(CSSP_SESSION_COOKIE) + 1) === 0) {
            $cookie = $part;
        }
    }
    if ($cookie === '') {
        return null; // not logged in
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $port = (int) ($_SERVER['SERVER_PORT'] ?? ($https ? 443 : 80));
    $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    $segs = array_map('rawurlencode', array_values(array_filter(explode('/', $dir), 'strlen')));
    $url = ($https ? 'https' : 'http') . '://127.0.0.1:' . $port . '/' . ($segs ? implode('/', $segs) . '/' : '')
        . 'api/' . $endpoint . ($query ? '?' . http_build_query($query) : '');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) {
        $host = 'localhost';
    }
    $headers = ['Accept: application/json', 'Cookie: ' . $cookie, 'Host: ' . $host];

    $status = 0;
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => ['method' => 'GET', 'header' => implode("\r\n", $headers), 'timeout' => 4, 'ignore_errors' => true],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }
    }
    if ($body === false || $status < 200 || $status >= 300) {
        return null;
    }
    $data = json_decode((string) $body, true);
    return is_array($data) ? $data : null;
}

/** The logged-in customer according to api/auth.php?action=session, or the sample customer in preview mode. */
function cssp_identity(): ?array
{
    $d = cssp_api_request('auth.php', ['action' => 'session']);
    if (is_array($d) && !empty($d['authenticated']) && isset($d['user']) && is_array($d['user'])) {
        $u = $d['user'];
        $email = trim((string) ($u['email'] ?? ''));
        $id = trim((string) ($u['id'] ?? $u['user_id'] ?? ''));
        $key = $id !== '' ? $id : $email;
        if ($key !== '') {
            return [
                'key' => $key,
                'name' => trim((string) ($u['full_name'] ?? $u['name'] ?? '')),
                'email' => $email,
                'phone' => trim((string) ($u['phone'] ?? '')),
                'role' => (string) ($u['role'] ?? ''),
                'demo' => false,
            ];
        }
    }
    if (cssp_is_demo()) {
        return ['key' => 'demo', 'name' => 'Marco Dela Cruz', 'email' => 'marco@example.com', 'phone' => '', 'role' => '', 'demo' => true];
    }
    return null;
}

/* ---------- database ---------- */
function cssp_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dir = dirname(CSSP_DB_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    $pdo = new PDO('sqlite:' . CSSP_DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $pdo->exec('CREATE TABLE IF NOT EXISTS account_profiles (
        user_key      TEXT PRIMARY KEY,
        full_name     TEXT NOT NULL DEFAULT \'\',
        email         TEXT NOT NULL DEFAULT \'\',
        phone         TEXT NOT NULL DEFAULT \'\',
        company       TEXT NOT NULL DEFAULT \'\',
        job_title     TEXT NOT NULL DEFAULT \'\',
        avatar_color  TEXT NOT NULL DEFAULT \'forest\',
        notify_orders INTEGER NOT NULL DEFAULT 1,
        notify_promos INTEGER NOT NULL DEFAULT 0,
        created_at    INTEGER NOT NULL,
        updated_at    INTEGER NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS account_addresses (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        user_key   TEXT NOT NULL,
        label      TEXT NOT NULL DEFAULT \'\',
        recipient  TEXT NOT NULL DEFAULT \'\',
        phone      TEXT NOT NULL DEFAULT \'\',
        line1      TEXT NOT NULL DEFAULT \'\',
        line2      TEXT NOT NULL DEFAULT \'\',
        city       TEXT NOT NULL DEFAULT \'\',
        province   TEXT NOT NULL DEFAULT \'\',
        postal     TEXT NOT NULL DEFAULT \'\',
        country    TEXT NOT NULL DEFAULT \'Philippines\',
        is_default INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_addr_user ON account_addresses (user_key)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS account_orders (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        user_key    TEXT NOT NULL,
        order_no    TEXT NOT NULL UNIQUE,
        created_at  INTEGER NOT NULL,
        status      TEXT NOT NULL DEFAULT \'placed\',
        payment     TEXT NOT NULL DEFAULT \'\',
        shipping    REAL NOT NULL DEFAULT 0,
        ship_name   TEXT NOT NULL DEFAULT \'\',
        ship_to     TEXT NOT NULL DEFAULT \'\',
        notes       TEXT NOT NULL DEFAULT \'\',
        courier     TEXT NOT NULL DEFAULT \'\',
        tracking_no TEXT NOT NULL DEFAULT \'\',
        eta         INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_user ON account_orders (user_key)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS account_order_items (
        id        INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id  INTEGER NOT NULL REFERENCES account_orders(id) ON DELETE CASCADE,
        name      TEXT NOT NULL,
        variant   TEXT NOT NULL DEFAULT \'\',
        qty       INTEGER NOT NULL DEFAULT 1,
        price     REAL NOT NULL DEFAULT 0
    )');
    return $pdo;
}

/* ---------- profile ---------- */
const CSSP_AVATARS = ['forest', 'pine', 'olive', 'sage', 'moss', 'charcoal'];

function cssp_profile_get(array $who): array
{
    $db = cssp_db();
    $st = $db->prepare('SELECT * FROM account_profiles WHERE user_key = ?');
    $st->execute([$who['key']]);
    $row = $st->fetch();
    if (!$row) {
        $now = time();
        $db->prepare('INSERT INTO account_profiles (user_key, full_name, email, phone, created_at, updated_at) VALUES (?,?,?,?,?,?)')
            ->execute([$who['key'], (string) $who['name'], (string) $who['email'], (string) ($who['phone'] ?? ''), $now, $now]);
        $st->execute([$who['key']]);
        $row = $st->fetch();
    }
    // Name and email belong to the real login account, so keep our copy in sync with it.
    if (empty($who['demo']) && (($who['name'] !== '' && $who['name'] !== $row['full_name']) || ($who['email'] !== '' && $who['email'] !== $row['email']))) {
        $db->prepare('UPDATE account_profiles SET full_name = ?, email = ? WHERE user_key = ?')
            ->execute([$who['name'] !== '' ? $who['name'] : $row['full_name'], $who['email'] !== '' ? $who['email'] : $row['email'], $who['key']]);
        $st->execute([$who['key']]);
        $row = $st->fetch();
    }
    return $row;
}

function cssp_profile_save(string $key, array $f): void
{
    cssp_db()->prepare('UPDATE account_profiles
        SET full_name = ?, email = ?, phone = ?, company = ?, job_title = ?, avatar_color = ?, updated_at = ?
        WHERE user_key = ?')
        ->execute([$f['full_name'], $f['email'], $f['phone'], $f['company'], $f['job_title'], $f['avatar_color'], time(), $key]);
}

function cssp_prefs_save(string $key, bool $orders, bool $promos): void
{
    cssp_db()->prepare('UPDATE account_profiles SET notify_orders = ?, notify_promos = ?, updated_at = ? WHERE user_key = ?')
        ->execute([$orders ? 1 : 0, $promos ? 1 : 0, time(), $key]);
}

/* ---------- addresses ---------- */
function cssp_addresses(string $key): array
{
    $st = cssp_db()->prepare('SELECT * FROM account_addresses WHERE user_key = ? ORDER BY is_default DESC, id ASC');
    $st->execute([$key]);
    return $st->fetchAll();
}

function cssp_address_save(string $key, ?int $id, array $a): void
{
    $db = cssp_db();
    $db->beginTransaction();
    try {
        $count = (int) $db->query('SELECT COUNT(*) FROM account_addresses WHERE user_key = ' . $db->quote($key))->fetchColumn();
        $makeDefault = !empty($a['is_default']) || ($id === null && $count === 0);

        if ($makeDefault) {
            $db->prepare('UPDATE account_addresses SET is_default = 0 WHERE user_key = ?')->execute([$key]);
        }
        if ($id === null) {
            $db->prepare('INSERT INTO account_addresses
                (user_key, label, recipient, phone, line1, line2, city, province, postal, country, is_default)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $key,
                    $a['label'],
                    $a['recipient'],
                    $a['phone'],
                    $a['line1'],
                    $a['line2'],
                    $a['city'],
                    $a['province'],
                    $a['postal'],
                    $a['country'],
                    $makeDefault ? 1 : 0
                ]);
        } else {
            $db->prepare('UPDATE account_addresses
                SET label = ?, recipient = ?, phone = ?, line1 = ?, line2 = ?, city = ?, province = ?, postal = ?, country = ?
                WHERE id = ? AND user_key = ?')
                ->execute([
                    $a['label'],
                    $a['recipient'],
                    $a['phone'],
                    $a['line1'],
                    $a['line2'],
                    $a['city'],
                    $a['province'],
                    $a['postal'],
                    $a['country'],
                    $id,
                    $key
                ]);
            if ($makeDefault) {
                $db->prepare('UPDATE account_addresses SET is_default = 1 WHERE id = ? AND user_key = ?')->execute([$id, $key]);
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function cssp_address_delete(string $key, int $id): void
{
    $db = cssp_db();
    $db->prepare('DELETE FROM account_addresses WHERE id = ? AND user_key = ?')->execute([$id, $key]);
    // If the default one was removed, promote the oldest remaining address.
    $has = (int) $db->query('SELECT COUNT(*) FROM account_addresses WHERE is_default = 1 AND user_key = ' . $db->quote($key))->fetchColumn();
    if ($has === 0) {
        $db->prepare('UPDATE account_addresses SET is_default = 1
            WHERE id = (SELECT id FROM account_addresses WHERE user_key = ? ORDER BY id ASC LIMIT 1)')->execute([$key]);
    }
}

function cssp_address_default(string $key, int $id): void
{
    $db = cssp_db();
    $db->prepare('UPDATE account_addresses SET is_default = CASE WHEN id = ? THEN 1 ELSE 0 END WHERE user_key = ?')
        ->execute([$id, $key]);
}

/* ---------- orders ---------- */
const CSSP_STEPS = [
    'placed' => 'Order placed',
    'confirmed' => 'Confirmed',
    'production' => 'In production',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
];
const CSSP_STATUS_LABEL = [
    'placed' => 'Order placed',
    'confirmed' => 'Confirmed',
    'production' => 'In production',
    'shipped' => 'On the way',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

function cssp_order_total(array $o): float
{
    $t = (float) $o['shipping'];
    foreach ($o['items'] as $it) {
        $t += (float) $it['price'] * (int) $it['qty'];
    }
    return $t;
}

function cssp_orders(array $who): array
{
    if (!empty($who['demo'])) {
        return cssp_demo_orders();
    }
    $api = cssp_api_orders();
    if ($api !== null) {
        return $api;
    }
    $db = cssp_db();
    $st = $db->prepare('SELECT * FROM account_orders WHERE user_key = ? ORDER BY created_at DESC, id DESC');
    $st->execute([$who['key']]);
    $orders = $st->fetchAll();
    $it = $db->prepare('SELECT name, variant, qty, price FROM account_order_items WHERE order_id = ? ORDER BY id ASC');
    foreach ($orders as &$o) {
        $it->execute([$o['id']]);
        $o['items'] = $it->fetchAll();
    }
    unset($o);
    return $orders;
}

/** Turns the status words your shop uses into the five steps shown on the page. */
function cssp_map_status(string $raw): string
{
    $r = strtolower(trim($raw));
    $map = [
        'pending' => 'placed',
        'new' => 'placed',
        'placed' => 'placed',
        'submitted' => 'placed',
        'received' => 'placed',
        'confirmed' => 'confirmed',
        'approved' => 'confirmed',
        'paid' => 'confirmed',
        'accepted' => 'confirmed',
        'processing' => 'production',
        'in_production' => 'production',
        'production' => 'production',
        'preparing' => 'production',
        'packing' => 'production',
        'in progress' => 'production',
        'shipped' => 'shipped',
        'out_for_delivery' => 'shipped',
        'in_transit' => 'shipped',
        'dispatched' => 'shipped',
        'for delivery' => 'shipped',
        'delivered' => 'delivered',
        'completed' => 'delivered',
        'complete' => 'delivered',
        'fulfilled' => 'delivered',
        'cancelled' => 'cancelled',
        'canceled' => 'cancelled',
        'rejected' => 'cancelled',
        'refunded' => 'cancelled',
        'failed' => 'cancelled',
    ];
    return $map[$r] ?? 'placed';
}

/**
 * Asks api/orders.php (GET) for this customer's orders. Understands a plain list or {"orders": [...]}.
 * Returns null if that endpoint cannot list orders, so the page falls back to the local table.
 */
function cssp_api_orders(): ?array
{
    $d = cssp_api_request('orders.php');
    if ($d === null) {
        return null;
    }
    $list = null;
    foreach (['orders', 'data', 'items', 'results'] as $k) {
        if (isset($d[$k]) && is_array($d[$k])) {
            $list = $d[$k];
            break;
        }
    }
    if ($list === null && ($d === [] || array_keys($d) === range(0, count($d) - 1))) {
        $list = $d;
    }
    if ($list === null) {
        return null;
    }
    $pick = static function (array $r, array $keys, $default = '') {
        foreach ($keys as $k) {
            if (isset($r[$k]) && $r[$k] !== '' && $r[$k] !== null) {
                return $r[$k];
            }
        }
        return $default;
    };
    $ts = static function ($v): int {
        if (is_numeric($v)) {
            return (int) $v;
        }
        $t = strtotime((string) $v);
        return $t ? $t : 0;
    };
    $out = [];
    foreach ($list as $i => $r) {
        if (!is_array($r)) {
            continue;
        }
        $items = [];
        foreach ((array) $pick($r, ['items', 'order_items', 'lines'], []) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $items[] = [
                'name' => (string) $pick($it, ['name', 'product_name', 'title', 'sku'], 'Item'),
                'variant' => (string) $pick($it, ['size_label', 'sizeLabel', 'size', 'variant'], ''),
                'qty' => max(1, (int) $pick($it, ['quantity', 'qty'], 1)),
                'price' => (float) $pick($it, ['unit_price', 'price', 'unit'], 0),
            ];
        }
        $cost = $pick($r, ['delivery_cost', 'shipping_cost', 'shipping', 'delivery_fee'], null);
        $addr = trim(implode("\n", array_filter([
            (string) $pick($r, ['address', 'shipping_address'], ''),
            trim($pick($r, ['city'], '') . ' ' . $pick($r, ['postal_code', 'postal'], '')),
            (string) $pick($r, ['phone'], ''),
        ], 'strlen')));
        $out[] = [
            'id' => (int) $pick($r, ['id'], $i + 1),
            'order_no' => (string) $pick($r, ['order_no', 'order_number', 'number', 'reference'], '#' . $pick($r, ['id'], $i + 1)),
            'created_at' => $ts($pick($r, ['created_at', 'placed_at', 'order_date', 'date'], 0)),
            'status' => cssp_map_status((string) $pick($r, ['status', 'order_status'], 'placed')),
            'payment' => (string) $pick($r, ['payment_method', 'payment'], ''),
            'shipping' => $cost === null ? 0.0 : (float) $cost,
            'shipping_tbc' => $cost === null || (float) $cost <= 0,
            'ship_name' => '',
            'ship_to' => $addr,
            'notes' => (string) $pick($r, ['notes', 'note'], ''),
            'courier' => (string) $pick($r, ['courier', 'carrier'], ''),
            'tracking_no' => (string) $pick($r, ['tracking_no', 'tracking_number'], ''),
            'eta' => $ts($pick($r, ['eta', 'estimated_delivery', 'delivered_at'], 0)),
            'items' => $items,
            'api' => true,
        ];
    }
    usort($out, static fn($a, $b) => $b['created_at'] <=> $a['created_at']);
    return $out;
}

/** Customer cancels their own order. Only allowed before production starts. */
function cssp_order_cancel(array $who, string $orderNo): bool
{
    if (!empty($who['demo'])) {
        return false;
    }
    $st = cssp_db()->prepare('UPDATE account_orders SET status = \'cancelled\'
        WHERE order_no = ? AND user_key = ? AND status IN (\'placed\',\'confirmed\')');
    $st->execute([$orderNo, $who['key']]);
    return $st->rowCount() > 0;
}

/**
 * Call this from your checkout once an order is placed, so it shows up in the customer's account.
 *   cssp_record_order($userKey, [
 *       ['name' => 'Coveralls (Navy)', 'variant' => 'L', 'qty' => 10, 'price' => 1000],
 *   ], ['shipping' => 250, 'payment' => 'Cash on delivery', 'ship_name' => 'Juan', 'ship_to' => 'Full address…']);
 * Returns the new order number.
 */
function cssp_record_order(string $userKey, array $items, array $o = []): string
{
    $db = cssp_db();
    $db->beginTransaction();
    try {
        $orderNo = 'CSSP-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $db->prepare('INSERT INTO account_orders
            (user_key, order_no, created_at, status, payment, shipping, ship_name, ship_to, notes)
            VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([
                $userKey,
                $orderNo,
                time(),
                'placed',
                (string) ($o['payment'] ?? ''),
                (float) ($o['shipping'] ?? 0),
                (string) ($o['ship_name'] ?? ''),
                (string) ($o['ship_to'] ?? ''),
                (string) ($o['notes'] ?? '')
            ]);
        $id = (int) $db->lastInsertId();
        $ins = $db->prepare('INSERT INTO account_order_items (order_id, name, variant, qty, price) VALUES (?,?,?,?,?)');
        foreach ($items as $it) {
            $ins->execute([
                $id,
                (string) $it['name'],
                (string) ($it['variant'] ?? ''),
                max(1, (int) ($it['qty'] ?? 1)),
                (float) ($it['price'] ?? 0)
            ]);
        }
        $db->commit();
        return $orderNo;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/** For your admin side: move an order along (placed, confirmed, production, shipped, delivered, cancelled). */
function cssp_update_order(string $orderNo, string $status, array $extra = []): void
{
    if (!isset(CSSP_STATUS_LABEL[$status])) {
        throw new InvalidArgumentException('Unknown status');
    }
    cssp_db()->prepare('UPDATE account_orders SET status = ?, courier = COALESCE(?, courier),
        tracking_no = COALESCE(?, tracking_no), eta = COALESCE(?, eta) WHERE order_no = ?')
        ->execute([$status, $extra['courier'] ?? null, $extra['tracking_no'] ?? null, $extra['eta'] ?? null, $orderNo]);
}

/* ---------- sample data for the preview mode ---------- */
function cssp_demo_orders(): array
{
    $d = 86400;
    $n = time();
    $addr = "Marco Dela Cruz · +63 917 000 0000\n12 Harbor Road, Brgy. San Roque\nSan Mateo, Rizal 1850\nPhilippines";
    return [
        [
            'id' => 5,
            'order_no' => 'CSSP-DEMO-0005',
            'created_at' => $n - 1 * $d,
            'status' => 'placed',
            'payment' => 'Bank transfer',
            'shipping' => 0,
            'ship_name' => 'Marco Dela Cruz',
            'ship_to' => $addr,
            'notes' => 'Embroider crew names on the left chest.',
            'courier' => '',
            'tracking_no' => '',
            'eta' => 0,
            'items' => [
                ['name' => 'Coveralls (Navy)', 'variant' => 'L', 'qty' => 40, 'price' => 1000],
                ['name' => 'Coveralls (Navy)', 'variant' => 'XL', 'qty' => 20, 'price' => 1000],
                ['name' => 'Reflective Jacket', 'variant' => 'L', 'qty' => 12, 'price' => 1300],
            ],
        ],
        [
            'id' => 4,
            'order_no' => 'CSSP-DEMO-0004',
            'created_at' => $n - 6 * $d,
            'status' => 'production',
            'payment' => 'Cash on delivery',
            'shipping' => 0,
            'ship_name' => 'Marco Dela Cruz',
            'ship_to' => $addr,
            'notes' => '',
            'courier' => '',
            'tracking_no' => '',
            'eta' => $n + 5 * $d,
            'items' => [
                ['name' => 'Chef Polo Long Sleeve', 'variant' => 'M', 'qty' => 15, 'price' => 800],
                ['name' => 'Chef Pants (Checkered)', 'variant' => 'M', 'qty' => 15, 'price' => 700],
                ['name' => 'Chef Cap', 'variant' => 'One size', 'qty' => 15, 'price' => 180],
            ],
        ],
        [
            'id' => 3,
            'order_no' => 'CSSP-DEMO-0003',
            'created_at' => $n - 12 * $d,
            'status' => 'shipped',
            'payment' => 'Credit card',
            'shipping' => 250,
            'ship_name' => 'Marco Dela Cruz',
            'ship_to' => $addr,
            'notes' => '',
            'courier' => 'LBC Express',
            'tracking_no' => 'LBC 1042 8830 5571',
            'eta' => $n + 2 * $d,
            'items' => [
                ['name' => 'MG Safety BS-07 High Cut', 'variant' => '42', 'qty' => 2, 'price' => 2100],
                ['name' => 'Anti-slip Galley Shoes', 'variant' => '41', 'qty' => 1, 'price' => 1450],
            ],
        ],
        [
            'id' => 2,
            'order_no' => 'CSSP-DEMO-0002',
            'created_at' => $n - 47 * $d,
            'status' => 'delivered',
            'payment' => 'Bank transfer',
            'shipping' => 0,
            'ship_name' => 'Marco Dela Cruz',
            'ship_to' => $addr,
            'notes' => '',
            'courier' => 'J&T Express',
            'tracking_no' => 'JT 7783 2140 06',
            'eta' => $n - 38 * $d,
            'items' => [
                ['name' => 'Winter Jacket', 'variant' => 'L', 'qty' => 10, 'price' => 1500],
                ['name' => 'Work Gloves', 'variant' => 'One size', 'qty' => 30, 'price' => 120],
            ],
        ],
        [
            'id' => 1,
            'order_no' => 'CSSP-DEMO-0001',
            'created_at' => $n - 96 * $d,
            'status' => 'cancelled',
            'payment' => 'Cash on delivery',
            'shipping' => 250,
            'ship_name' => 'Marco Dela Cruz',
            'ship_to' => $addr,
            'notes' => 'Wrong size chart used. Reordered as DEMO-0002.',
            'courier' => '',
            'tracking_no' => '',
            'eta' => 0,
            'items' => [
                ['name' => 'Rain Jacket', 'variant' => 'M', 'qty' => 4, 'price' => 950],
            ],
        ],
    ];
}