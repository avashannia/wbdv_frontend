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
/* customer profile, address, and account data helpers live here */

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
    $pdo->exec('CREATE TABLE IF NOT EXISTS account_saved_payments (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        user_key     TEXT NOT NULL,
        method       TEXT NOT NULL,
        account_ref  TEXT NOT NULL DEFAULT \'\',
        card_brand   TEXT NOT NULL DEFAULT \'\',
        card_last4   TEXT NOT NULL DEFAULT \'\',
        card_expiry  TEXT NOT NULL DEFAULT \'\',
        updated_at   INTEGER NOT NULL,
        UNIQUE (user_key, method)
    )');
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
    // Checkout simulation: extra order columns (added once to databases created before this version).
    $have = array_column($pdo->query('PRAGMA table_info(account_orders)')->fetchAll(), 'name');
    foreach ([
        'discount' => 'REAL NOT NULL DEFAULT 0',
        'voucher' => "TEXT NOT NULL DEFAULT ''",
        'currency' => "TEXT NOT NULL DEFAULT 'PHP'",
        'contact_email' => "TEXT NOT NULL DEFAULT ''",
        'contact_phone' => "TEXT NOT NULL DEFAULT ''",
    ] as $col => $def) {
        if (!in_array($col, $have, true)) {
            $pdo->exec('ALTER TABLE account_orders ADD COLUMN ' . $col . ' ' . $def);
        }
    }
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

function cssp_saved_payment_methods(string $key): array
{
    $statement = cssp_db()->prepare(
        'SELECT id, method, account_ref, card_brand, card_last4, card_expiry, updated_at
         FROM account_saved_payments WHERE user_key = ? ORDER BY updated_at DESC, id DESC'
    );
    $statement->execute([$key]);
    return $statement->fetchAll();
}

/* ---------- orders ---------- */
const CSSP_STEPS = [
    'placed' => 'Order placed',
    'confirmed' => 'Confirmed',
    'production' => 'In production',
    'ready_to_ship' => 'Ready to Ship',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
];
const CSSP_STATUS_LABEL = [
    'placed' => 'Order placed',
    'confirmed' => 'Confirmed',
    'production' => 'In production',
    'ready_to_ship' => 'Ready to Ship',
    'shipped' => 'On the way',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

function cssp_order_total(array $o): float
{
    $t = (float) $o['shipping'] - (float) ($o['discount'] ?? 0);
    foreach ($o['items'] as $it) {
        $t += (float) $it['price'] * (int) $it['qty'];
    }
    return max(0.0, $t);
}

/** Orders placed through the account-page checkout (stored in the local SQLite file). */
function cssp_local_orders(string $key): array
{
    $db = cssp_db();
    $st = $db->prepare('SELECT * FROM account_orders WHERE user_key = ? ORDER BY created_at DESC, id DESC');
    $st->execute([$key]);
    $orders = $st->fetchAll();
    $it = $db->prepare('SELECT name, variant, qty, price FROM account_order_items WHERE order_id = ? ORDER BY id ASC');
    foreach ($orders as &$o) {
        $it->execute([$o['id']]);
        $o['items'] = $it->fetchAll();
    }
    unset($o);
    return $orders;
}

function cssp_orders(array $who): array
{
    $local = cssp_local_orders((string) $who['key']);
    if (!empty($who['demo'])) {
        $all = array_merge($local, cssp_demo_orders());
    } else {
        $all = array_merge(cssp_api_orders() ?? [], $local); // shop API orders + checkout orders
    }
    usort($all, static fn($a, $b) => (int) $b['created_at'] <=> (int) $a['created_at']);
    return $all;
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
        'ready_to_ship' => 'ready_to_ship',
        'ready to ship' => 'ready_to_ship',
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
    $d = cssp_api_request('orders.php', ['scope' => 'mine']);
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
        $currency = strtoupper((string) $pick($r, ['currency'], 'PHP'));
        $priceRate = CSSP_CURRENCIES[$currency] ?? 1.0;
        $paymentMethod = (string) $pick($r, ['payment_method', 'payment'], '');
        $paymentLabels = [
            'gcash' => 'GCash (simulated)',
            'maya' => 'PayMaya (simulated)',
            'cod' => 'Cash on Delivery',
            'card' => 'Card (simulated)',
        ];
        $items = [];
        foreach ((array) $pick($r, ['items', 'order_items', 'lines'], []) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $items[] = [
                'name' => (string) $pick($it, ['name', 'product_name', 'title', 'sku'], 'Item'),
                'variant' => (string) $pick($it, ['size_label', 'sizeLabel', 'size', 'variant'], ''),
                'qty' => max(1, (int) $pick($it, ['quantity', 'qty'], 1)),
                'price' => round((float) $pick($it, ['unit_price', 'price', 'unit'], 0) / $priceRate, 2),
            ];
        }
        $cost = $pick($r, ['delivery_cost', 'shipping_cost', 'shipping_fee', 'shipping', 'delivery_fee'], null);
        $discount = (float) $pick($r, ['discount_amount', 'discount'], 0);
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
            'currency' => isset(CSSP_CURRENCIES[$currency]) ? $currency : 'PHP',
            'payment' => $paymentLabels[$paymentMethod] ?? $paymentMethod,
            'payment_status' => (string) $pick($r, ['payment_status'], 'pending'),
            'shipping' => $cost === null ? 0.0 : round((float) $cost / $priceRate, 2),
            'discount' => round($discount / $priceRate, 2),
            'shipping_tbc' => $cost === null || (float) $cost <= 0,
            'ship_name' => (string) $pick($r, ['contact_name'], ''),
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
 *   ], ['shipping' => 250, 'payment' => 'Cash on delivery', 'ship_name' => 'Juan', 'ship_to' => 'Full address…',
 *       'discount' => 100, 'voucher' => 'HOLIDAY2026', 'currency' => 'PHP']);
 * Returns the new order number, formatted ORD-YYYYMMDD-#### (e.g. ORD-20261210-4829).
 */
function cssp_record_order(string $userKey, array $items, array $o = []): string
{
    $db = cssp_db();
    $db->beginTransaction();
    try {
        // Order ID: ORD + year-month-day + a random 4-digit number, e.g. ORD-20261210-4829 (retry if taken)
        $orderNo = '';
        $chk = $db->prepare('SELECT 1 FROM account_orders WHERE order_no = ?');
        for ($i = 0; $i < 15 && $orderNo === ''; $i++) {
            $try = 'ORD-' . date('Ymd') . '-' . random_int(1000, 9999);
            $chk->execute([$try]);
            if (!$chk->fetchColumn()) {
                $orderNo = $try;
            }
        }
        if ($orderNo === '') {
            throw new RuntimeException('Could not create an order number.');
        }
        $db->prepare('INSERT INTO account_orders
            (user_key, order_no, created_at, status, payment, shipping, ship_name, ship_to, notes,
             discount, voucher, currency, contact_email, contact_phone)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $userKey,
                $orderNo,
                time(),
                'placed',
                (string) ($o['payment'] ?? ''),
                (float) ($o['shipping'] ?? 0),
                (string) ($o['ship_name'] ?? ''),
                (string) ($o['ship_to'] ?? ''),
                (string) ($o['notes'] ?? ''),
                (float) ($o['discount'] ?? 0),
                (string) ($o['voucher'] ?? ''),
                (string) ($o['currency'] ?? 'PHP'),
                (string) ($o['contact_email'] ?? ''),
                (string) ($o['contact_phone'] ?? '')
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

/* =====================================================================
 * Checkout (simulation): voucher rules, strict validation, placing an order, receipt data.
 * Nothing here talks to a payment provider. Card numbers and security codes are never sent
 * to the server: the page only sends the brand, the last 4 digits and the expiry.
 * ===================================================================== */

/* Keep these 2 vouchers identical to VOUCHERS in js files/shop-core.js (amounts are in PHP). */
const CSSP_VOUCHERS = [
    'HOLIDAY2026' => ['title' => 'Holiday Sale', 'type' => 'percent', 'value' => 10.0, 'cap' => 500.0, 'min' => 0.0, 'expires' => '2027-01-31', 'first_order' => false],
    'NEWUSER' => ['title' => 'New User', 'type' => 'fixed', 'value' => 150.0, 'cap' => 0.0, 'min' => 1000.0, 'expires' => '', 'first_order' => true],
];
const CSSP_CURRENCIES = ['PHP' => 1.0, 'USD' => 0.0172, 'EUR' => 0.0159];

/** Is this voucher usable on this subtotal? Returns ['ok' => bool, 'discount' => float, 'message' => string]. */
function cssp_voucher_apply(string $code, float $subtotal, bool $hasOrders): array
{
    $code = strtoupper(trim($code));
    $v = CSSP_VOUCHERS[$code] ?? null;
    $no = static fn(string $m): array => ['ok' => false, 'discount' => 0.0, 'message' => $m];
    if ($v === null) {
        return $no($code . ' is not a valid voucher code.');
    }
    if ($v['expires'] !== '' && time() > (int) strtotime($v['expires'] . ' 23:59:59')) {
        return $no('The ' . $v['title'] . ' voucher has expired.');
    }
    if ($v['first_order'] && $hasOrders) {
        return $no($code . ' is for first orders only.');
    }
    if ($subtotal <= 0) {
        return $no('Add items to your cart to use a voucher.');
    }
    if ($subtotal < $v['min']) {
        return $no('This voucher needs a subtotal of at least PHP ' . number_format($v['min'], 2) . '.');
    }
    $d = $v['type'] === 'percent'
        ? min(round($subtotal * $v['value'] / 100, 2), $v['cap'] > 0 ? $v['cap'] : INF)
        : min($v['value'], $subtotal);
    return ['ok' => true, 'discount' => round((float) $d, 2), 'message' => ''];
}

function cssp_ck_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/** Trim, turn control characters / line breaks into spaces and collapse repeated spaces. */
function cssp_ck_clean($v): string
{
    $s = is_scalar($v) ? (string) $v : '';
    $s = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $s) ?? '';
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';
    return trim($s);
}

/** [regex, hint] for a country's postal code (same table as POSTAL in checkout.js). */
function cssp_ck_postal(string $country): array
{
    static $map = null;
    if ($map === null) {
        $map = [
            'Philippines' => ['/^\d{4}$/', '4 digits, e.g. 1900'],
            'United States' => ['/^\d{5}(-\d{4})?$/', 'e.g. 10001'],
            'Puerto Rico' => ['/^\d{5}(-\d{4})?$/', 'e.g. 00901'],
            'Guam' => ['/^\d{5}(-\d{4})?$/', 'e.g. 96910'],
            'Ecuador' => ['/^\d{6}$/', '6 digits'],
            'Netherlands' => ['/^\d{4} ?[A-Za-z]{2}$/', 'e.g. 1012 AB'],
            'Portugal' => ['/^\d{4}-\d{3}$/', 'e.g. 1000-001'],
            'Ireland' => ['/^[A-Za-z0-9]{3} ?[A-Za-z0-9]{4}$/', 'Eircode, e.g. D02 X285'],
            'Malta' => ['/^[A-Za-z]{3} ?\d{2,4}$/', 'e.g. VLT 1117'],
            'Latvia' => ['/^(LV-)?\d{4}$/', 'e.g. LV-1050'],
            'Greece' => ['/^\d{3} ?\d{2}$/', 'e.g. 105 57'],
            'Slovakia' => ['/^\d{3} ?\d{2}$/', 'e.g. 811 01'],
        ];
        foreach (['Germany', 'France', 'Spain', 'Italy', 'Finland', 'Estonia', 'Croatia', 'Monaco', 'Montenegro'] as $c) {
            $map[$c] = ['/^\d{5}$/', '5 digits'];
        }
        foreach (['Austria', 'Belgium', 'Luxembourg', 'Slovenia', 'Cyprus', 'Bulgaria', 'El Salvador', 'Panama'] as $c) {
            $map[$c] = ['/^\d{4}$/', '4 digits'];
        }
    }
    return $map[$country] ?? ['/^[A-Za-z0-9][A-Za-z0-9 -]{2,9}$/', '3 to 10 letters or numbers'];
}

/**
 * Strict validation of a checkout request. Returns [cleanData, errors]. Rules match checkout.js.
 * Field keys in $errors: name, email, phone, country, region, city, postal, line1, line2, notes,
 * plus voucher, payment, currency, items (shown above the form).
 */
function cssp_ck_validate(array $in, bool $hasOrders): array
{
    $c = [];
    $e = [];
    $rxName = '/^\p{L}[\p{L}\p{M} .\'’-]*$/u';
    $rxPlace = '/^\p{L}[\p{L}\p{M} .\'’()-]*$/u';
    $rxAddr = '/^[\p{L}\p{N} .,#\'’\/()-]+$/u';
    $letters = static fn(string $s): int => (int) preg_match_all('/\p{L}/u', $s);

    // Name
    $v = cssp_ck_clean($in['name'] ?? '');
    if ($v === '') {
        $e['name'] = 'Enter your full name.';
    } elseif (cssp_ck_len($v) > 80) {
        $e['name'] = 'Name is too long (80 characters max).';
    } elseif (!preg_match($rxName, $v)) {
        $e['name'] = 'Use letters, spaces, apostrophes, hyphens or periods only (no numbers or symbols).';
    } elseif ($letters($v) < 2) {
        $e['name'] = 'Name must have at least 2 letters.';
    }
    $c['name'] = $v;

    // Email
    $v = trim((string) ($in['email'] ?? ''));
    if ($v === '') {
        $e['email'] = 'Enter your email address.';
    } elseif (strpos($v, '@') === false) {
        $e['email'] = 'Email must contain an @ symbol.';
    } elseif (substr_count($v, '@') > 1) {
        $e['email'] = 'Email can only contain one @ symbol.';
    } elseif (
        strlen($v) > 120 || strpos($v, '..') !== false
        || !preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/', $v)
        || !filter_var($v, FILTER_VALIDATE_EMAIL)
    ) {
        $e['email'] = 'Enter a valid email address, like name@example.com.';
    }
    $c['email'] = $v;

    // Phone: digits only (optional leading +, spaces and dashes allowed), 7 to 15 digits
    $v = trim((string) ($in['phone'] ?? ''));
    $digits = preg_replace('/\D/', '', $v) ?? '';
    if ($v === '') {
        $e['phone'] = 'Enter your phone number.';
    } elseif (preg_match('/[^\d+\s-]/', $v)) {
        $e['phone'] = 'Phone number can only contain numbers (optional + at the start, spaces and dashes are fine).';
    } elseif (strpos($v, '+') > 0 || substr_count($v, '+') > 1) {
        $e['phone'] = 'The + sign is only allowed once, at the start.';
    } elseif (strlen($digits) < 7 || strlen($digits) > 15) {
        $e['phone'] = 'Phone number must have 7 to 15 digits.';
    } elseif (preg_match('/^(\d)\1+$/', $digits)) {
        $e['phone'] = 'Enter a real phone number.';
    }
    $c['phone'] = $v;

    // Country, region, city, postal code
    $country = cssp_ck_clean($in['country'] ?? '');
    if ($country === '') {
        $e['country'] = 'Choose your country.';
    } elseif (cssp_ck_len($country) < 2 || cssp_ck_len($country) > 60 || !preg_match($rxPlace, $country)) {
        $e['country'] = 'Choose a valid country.';
    }
    $c['country'] = $country;

    $v = cssp_ck_clean($in['region'] ?? '');
    $what = $country === 'Philippines' ? 'province' : 'state or region';
    if ($v === '') {
        $e['region'] = 'Enter your ' . $what . '.';
    } elseif (cssp_ck_len($v) < 2 || cssp_ck_len($v) > 60 || !preg_match($rxPlace, $v)) {
        $e['region'] = 'Enter a valid ' . $what . ' (letters, spaces, hyphens or periods; 2 to 60 characters).';
    }
    $c['region'] = $v;

    $v = cssp_ck_clean($in['city'] ?? '');
    if ($v === '') {
        $e['city'] = 'Enter or choose your city.';
    } elseif (cssp_ck_len($v) < 2 || cssp_ck_len($v) > 60 || !preg_match($rxPlace, $v)) {
        $e['city'] = 'City can only contain letters, spaces, hyphens or periods (2 to 60 characters).';
    }
    $c['city'] = $v;

    $v = cssp_ck_clean($in['postal'] ?? '');
    [$prx, $phint] = cssp_ck_postal($country);
    if ($v === '') {
        $e['postal'] = 'Enter your postal code.';
    } elseif (!preg_match($prx, $v)) {
        $e['postal'] = 'Enter a valid postal code (' . $phint . ').';
    }
    $c['postal'] = $v;

    // Address lines + notes
    $v = cssp_ck_clean($in['line1'] ?? '');
    if ($v === '') {
        $e['line1'] = 'Enter your street address.';
    } elseif (cssp_ck_len($v) < 5) {
        $e['line1'] = 'Address is too short (at least 5 characters).';
    } elseif (cssp_ck_len($v) > 120) {
        $e['line1'] = 'Address is too long (120 characters max).';
    } elseif (!$letters($v)) {
        $e['line1'] = 'Include a street or building name, not just numbers.';
    } elseif (!preg_match($rxAddr, $v)) {
        $e['line1'] = 'Address has characters that are not allowed.';
    }
    $c['line1'] = $v;

    $v = cssp_ck_clean($in['line2'] ?? '');
    if ($v !== '' && (cssp_ck_len($v) < 2 || cssp_ck_len($v) > 120 || !preg_match($rxAddr, $v))) {
        $e['line2'] = 'Address line 2 has characters or a length that is not allowed.';
    }
    $c['line2'] = $v;

    $v = cssp_ck_clean($in['notes'] ?? '');
    if (cssp_ck_len($v) > 200) {
        $e['notes'] = 'Notes are limited to 200 characters.';
    }
    $c['notes'] = $v;

    // Currency + payment method (GCash and COD only for PHP orders delivered in the Philippines)
    $cur = strtoupper(cssp_ck_clean($in['currency'] ?? ''));
    if (!isset(CSSP_CURRENCIES[$cur])) {
        $e['currency'] = 'Choose PHP, USD or EUR.';
        $cur = 'PHP';
    }
    $c['currency'] = $cur;
    $local = $cur === 'PHP' && $country === 'Philippines';
    $pay = (string) ($in['payment'] ?? '');
    $allowed = $local ? ['gcash', 'maya', 'cod', 'card'] : ['maya', 'card'];
    if (!in_array($pay, $allowed, true)) {
        $e['payment'] = $pay === ''
            ? 'Choose a payment method.'
            : 'That payment method is not available for this currency and country.';
    }
    $c['payment'] = $pay;
    $c['pay_label'] = '';
    if ($pay === 'card') {
        $brand = cssp_ck_clean($in['card_brand'] ?? '');
        $last4 = (string) ($in['card_last4'] ?? '');
        $exp = (string) ($in['card_exp'] ?? '');
        $okExp = false;
        if (preg_match('/^(\d{2})\/(\d{2})$/', $exp, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12) {
            // the card must expire AFTER the current month/year
            $okExp = ((2000 + (int) $m[2]) * 12 + (int) $m[1]) > ((int) date('Y') * 12 + (int) date('n'));
        }
        if (!in_array($brand, ['Visa', 'Mastercard', 'Amex', 'JCB', 'Discover', 'Card'], true) || !preg_match('/^\d{4}$/', $last4)) {
            $e['payment'] = 'Please re-enter your card details.';
        } elseif (!$okExp) {
            $e['payment'] = 'The card expiry must be after the current month and year.';
        }
        $c['pay_label'] = 'Card ' . $brand . ' •••• ' . $last4 . ' (simulated)';
    } elseif ($pay === 'gcash') {
        $c['pay_label'] = 'GCash (simulated)';
    } elseif ($pay === 'maya') {
        $c['pay_label'] = 'PayMaya (simulated)';
    } elseif ($pay === 'cod') {
        $c['pay_label'] = 'Cash on Delivery';
    }

    // Items (prices are in PHP; in this simulation they come from the cart)
    $items = [];
    $sub = 0.0;
    $raw = $in['items'] ?? null;
    if (!is_array($raw) || !$raw || count($raw) > 60) {
        $e['items'] = 'Your cart is empty. Add a product first.';
    } else {
        $quantityTotal = 0;
        foreach ($raw as $it) {
            $it = is_array($it) ? $it : [];
            $name = cssp_ck_clean($it['name'] ?? '');
            $qty = $it['qty'] ?? null;
            $price = $it['price'] ?? null;
            if (
                $name === '' || cssp_ck_len($name) > 120 || !is_numeric($qty) || (int) $qty != $qty || (int) $qty < 1 || (int) $qty > 999
                || !is_numeric($price) || (float) $price < 0 || (float) $price > 1000000 || cssp_ck_clean($it['sku'] ?? '') === ''
            ) {
                $e['items'] = 'One of the items in your cart is not valid. Please review your cart.';
                break;
            }
            $quantityTotal += (int) $qty;
            if ($quantityTotal > 20) {
                $e['items'] = 'Online orders are limited to 20 units. Request a quote for orders of 21 or more.';
                break;
            }
            $items[] = ['name' => $name, 'variant' => mb_substr(cssp_ck_clean($it['variant'] ?? ''), 0, 60), 'qty' => (int) $qty, 'price' => round((float) $price, 2)];
            $sub += round((float) $price, 2) * (int) $qty;
        }
    }
    $c['items'] = $items;
    $c['subtotal'] = round($sub, 2);

    // Voucher (the server decides the discount, never the browser)
    $c['voucher'] = '';
    $c['discount'] = 0.0;
    $code = strtoupper(cssp_ck_clean($in['voucher'] ?? ''));
    if ($code !== '') {
        $r = cssp_voucher_apply($code, $c['subtotal'], $hasOrders);
        if ($r['ok']) {
            $c['voucher'] = $code;
            $c['discount'] = $r['discount'];
        } else {
            $e['voucher'] = $r['message'];
        }
    }
    return [$c, $e];
}

/** Everything the PDF receipt needs, from an order array (same shape cssp_orders() returns). */
function cssp_receipt_data(array $o, array $who = []): array
{
    $items = [];
    $sub = 0.0;
    foreach (($o['items'] ?? []) as $it) {
        $q = (int) $it['qty'];
        $p = (float) $it['price'];
        $sub += $p * $q;
        $items[] = ['name' => (string) $it['name'], 'variant' => (string) ($it['variant'] ?? ''), 'qty' => $q, 'price' => $p];
    }
    $ship = (float) ($o['shipping'] ?? 0);
    $disc = (float) ($o['discount'] ?? 0);
    $cur = (string) ($o['currency'] ?? 'PHP');
    return [
        'order_no' => (string) $o['order_no'],
        'created_at' => (int) $o['created_at'],
        'status' => (string) ($o['status'] ?? 'placed'),
        'payment' => (string) ($o['payment'] ?? ''),
        'currency' => isset(CSSP_CURRENCIES[$cur]) ? $cur : 'PHP',
        'items' => $items,
        'subtotal' => round($sub, 2),
        'discount' => round($disc, 2),
        'voucher' => (string) ($o['voucher'] ?? ''),
        'shipping' => round($ship, 2),
        'total' => round(max(0.0, $sub + $ship - $disc), 2),
        'ship_name' => (string) (($o['ship_name'] ?? '') !== '' ? $o['ship_name'] : ($who['name'] ?? '')),
        'ship_to' => (string) ($o['ship_to'] ?? ''),
        'email' => (string) (($o['contact_email'] ?? '') !== '' ? $o['contact_email'] : ($who['email'] ?? '')),
        'phone' => (string) (($o['contact_phone'] ?? '') !== '' ? $o['contact_phone'] : ($who['phone'] ?? '')),
        'notes' => (string) ($o['notes'] ?? ''),
    ];
}

/** Validates and records a checkout. Returns ['ok' => true, 'order_no' => ..., 'receipt' => [...]] or ['ok' => false, 'errors' => [...]]. */
function cssp_ck_place(array $who, array $in): array
{
    $hasOrders = false;
    foreach (cssp_orders($who) as $o) {
        if (($o['status'] ?? '') !== 'cancelled') {
            $hasOrders = true;
            break;
        }
    }
    [$c, $e] = cssp_ck_validate($in, $hasOrders);
    if ($e) {
        return ['ok' => false, 'errors' => $e, 'message' => 'Please check the highlighted details.'];
    }
    $shipTo = $c['name'] . ' · ' . $c['phone'] . "\n"
        . $c['line1'] . ($c['line2'] !== '' ? ', ' . $c['line2'] : '') . "\n"
        . $c['city'] . ', ' . $c['region'] . ' ' . $c['postal'] . "\n"
        . $c['country'];
    $orderNo = cssp_record_order((string) $who['key'], $c['items'], [
        'payment' => $c['pay_label'],
        'shipping' => 0,
        'ship_name' => $c['name'],
        'ship_to' => $shipTo,
        'notes' => $c['notes'],
        'discount' => $c['discount'],
        'voucher' => $c['voucher'],
        'currency' => $c['currency'],
        'contact_email' => $c['email'],
        'contact_phone' => $c['phone'],
    ]);

    if (!empty($in['save_address'])) { // optional: keep this address for next time (max 10)
        try {
            if (count(cssp_addresses((string) $who['key'])) < 10) {
                cssp_address_save((string) $who['key'], null, [
                    'label' => 'Checkout',
                    'recipient' => $c['name'],
                    'phone' => $c['phone'],
                    'line1' => $c['line1'],
                    'line2' => $c['line2'],
                    'city' => $c['city'],
                    'province' => $c['region'],
                    'postal' => $c['postal'],
                    'country' => $c['country'],
                    'is_default' => 0,
                ]);
            }
        } catch (Throwable $e2) {
            error_log('[cssp checkout] address not saved: ' . $e2->getMessage());
        }
    }

    $receipt = cssp_receipt_data([
        'order_no' => $orderNo,
        'created_at' => time(),
        'status' => 'placed',
        'payment' => $c['pay_label'],
        'currency' => $c['currency'],
        'shipping' => 0,
        'discount' => $c['discount'],
        'voucher' => $c['voucher'],
        'ship_name' => $c['name'],
        'ship_to' => $shipTo,
        'notes' => $c['notes'],
        'contact_email' => $c['email'],
        'contact_phone' => $c['phone'],
        'items' => $c['items'],
    ], $who);
    return ['ok' => true, 'order_no' => $orderNo, 'receipt' => $receipt];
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