<?php
declare(strict_types=1);

require __DIR__ . '/account_data.php';

/* keep private account details behind the customer session */
$who = cssp_identity();
if ($who === null) {
    $sep = strpos(CSSP_LOGIN_URL, '?') !== false ? '&' : '?';
    header('Location: ' . CSSP_LOGIN_URL . $sep . 'next=account.php');
    exit;
}
if (in_array($who['role'] ?? '', ['owner', 'admin'], true)) {
    header('Location: ./dashboard.php');
    exit;
}
header('Cache-Control: no-store');

if (empty($_SESSION['cssp_csrf'])) {
    $_SESSION['cssp_csrf'] = bin2hex(random_bytes(32));
}
$csrf = (string) $_SESSION['cssp_csrf'];

/* ---------- helpers for this page ---------- */
function ac_str(string $k, int $max): string
{
    $v = trim((string) ($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v) ?? '';
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

function ac_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $parts = array_values(array_filter($parts, static fn($p) => $p !== ''));
    if (!$parts) {
        return '?';
    }
    $first = function_exists('mb_substr') ? mb_substr($parts[0], 0, 1) : substr($parts[0], 0, 1);
    $last = count($parts) > 1
        ? (function_exists('mb_substr') ? mb_substr($parts[count($parts) - 1], 0, 1) : substr($parts[count($parts) - 1], 0, 1))
        : '';
    return function_exists('mb_strtoupper') ? mb_strtoupper($first . $last) : strtoupper($first . $last);
}

function ac_price(float $n): string
{
    return '<span data-php="' . h(number_format($n, 2, '.', '')) . '">' . h(cssp_money($n)) . '</span>';
}

function ac_payment_summary(array $method): string
{
    if ($method['method'] === 'card') {
        return trim((string) $method['card_brand']) . ' ·•••• ' . (string) $method['card_last4']
            . ((string) $method['card_expiry'] !== '' ? ' · Expires ' . (string) $method['card_expiry'] : '');
    }
    $account = (string) $method['account_ref'];
    if (strpos($account, '@') !== false) {
        list($local, $domain) = explode('@', $account, 2);
        $account = substr($local, 0, 1) . str_repeat('*', max(3, strlen($local) - 1)) . '@' . $domain;
    } else {
        $digits = preg_replace('/\D/', '', $account) ?? '';
        $account = '•••• ' . substr($digits, -4);
    }
    return $account;
}

/** One labelled input. $o: type, error, wide, attrs[] */
function ac_f(string $label, string $id, string $name, string $val, array $o = []): string
{
    $err = (string) ($o['error'] ?? '');
    $attr = '';
    foreach (($o['attrs'] ?? []) as $k => $v) {
        $attr .= ' ' . h($k) . '="' . h($v) . '"';
    }
    $cls = 'ac-f' . (!empty($o['wide']) ? ' wide' : '') . ($err !== '' ? ' has-err' : '');
    return '<div class="' . $cls . '"><label for="' . h($id) . '">' . h($label) . '</label>'
        . '<input id="' . h($id) . '" name="' . h($name) . '" type="' . h($o['type'] ?? 'text') . '" value="' . h($val) . '"'
        . $attr . ($err !== '' ? ' aria-invalid="true"' : '') . '>'
        . ($err !== '' ? '<small class="ac-err">' . h($err) . '</small>' : '') . '</div>';
}

function ac_addr_form(string $p, array $a, array $err, ?int $id, string $csrf): string
{
    $v = static fn(string $k): string => (string) ($a[$k] ?? '');
    $e = static fn(string $k): string => (string) ($err[$k] ?? '');
    $h = '<form method="post" action="account.php#addresses" class="ac-form" novalidate>'
        . '<input type="hidden" name="csrf" value="' . h($csrf) . '">'
        . '<input type="hidden" name="action" value="address_save">'
        . ($id !== null ? '<input type="hidden" name="address_id" value="' . (int) $id . '">' : '')
        . '<div class="ac-grid">'
        . ac_f('Label (Home, Office, Warehouse…)', $p . '-label', 'label', $v('label'), ['error' => $e('label'), 'attrs' => ['maxlength' => 30, 'placeholder' => 'Office', 'required' => 'required']])
        . ac_f('Recipient', $p . '-recipient', 'recipient', $v('recipient'), ['error' => $e('recipient'), 'attrs' => ['maxlength' => 80, 'autocomplete' => 'name', 'required' => 'required']])
        . ac_f('Phone', $p . '-phone', 'phone', $v('phone'), ['error' => $e('phone'), 'type' => 'tel', 'attrs' => ['maxlength' => 16, 'autocomplete' => 'tel', 'required' => 'required']])
        . ac_f('Address line 1', $p . '-line1', 'line1', $v('line1'), ['error' => $e('line1'), 'wide' => true, 'attrs' => ['maxlength' => 120, 'autocomplete' => 'address-line1', 'required' => 'required']])
        . ac_f('Address line 2 (optional)', $p . '-line2', 'line2', $v('line2'), ['error' => $e('line2'), 'wide' => true, 'attrs' => ['maxlength' => 120, 'autocomplete' => 'address-line2']])
        . ac_f('City / Municipality', $p . '-city', 'city', $v('city'), ['error' => $e('city'), 'attrs' => ['maxlength' => 60, 'autocomplete' => 'address-level2', 'required' => 'required']])
        . ac_f('Province', $p . '-province', 'province', $v('province'), ['error' => $e('province'), 'attrs' => ['maxlength' => 60, 'autocomplete' => 'address-level1', 'required' => 'required']])
        . ac_f('Postal code', $p . '-postal', 'postal', $v('postal'), ['error' => $e('postal'), 'attrs' => ['maxlength' => 12, 'inputmode' => 'numeric', 'pattern' => '[0-9]{3,12}', 'autocomplete' => 'postal-code', 'required' => 'required']])
        . ac_f('Country', $p . '-country', 'country', $v('country') !== '' ? $v('country') : 'Philippines', ['error' => $e('country'), 'attrs' => ['maxlength' => 60, 'autocomplete' => 'country-name', 'required' => 'required']])
        . '</div>'
        . '<label class="ac-check"><input type="checkbox" name="is_default" value="1"' . (!empty($a['is_default']) ? ' checked' : '') . '> <span>Use as my default delivery address</span></label>'
        . '<div class="ac-actions"><button class="pill" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save address</button></div>'
        . '</form>';
    return $h;
}

function ac_tracker(array $o): string
{
    if ($o['status'] === 'cancelled') {
        return '<p class="ac-cancelled"><i class="fa-solid fa-ban"></i> This order was cancelled.</p>';
    }
    $icons = ['placed' => 'receipt', 'confirmed' => 'circle-check', 'production' => 'scissors', 'ready_to_ship' => 'box', 'shipped' => 'truck-fast', 'delivered' => 'box-open'];
    $keys = array_keys(CSSP_STEPS);
    $idx = array_search($o['status'], $keys, true);
    $idx = $idx === false ? 0 : (int) $idx;
    $done = $o['status'] === 'delivered';
    $p = $done ? count($keys) - 1 : $idx;
    $h = '<ol class="ac-track" style="--p:' . $p . ';--n:' . (count($keys) - 1) . '" aria-label="Order progress">';
    foreach ($keys as $i => $k) {
        $cls = ($done || $i < $idx) ? 'done' : ($i === $idx ? 'now' : '');
        $ic = ($done || $i < $idx) ? 'check' : $icons[$k];
        $h .= '<li class="' . $cls . '"' . ($i === $idx ? ' aria-current="step"' : '') . '><i class="fa-solid fa-' . $ic . '"></i><span>' . h(CSSP_STEPS[$k]) . '</span></li>';
    }
    return $h . '</ol>';
}

function ac_order(array $o, string $csrf, bool $open = false): string
{
    $units = 0;
    $names = [];
    foreach ($o['items'] as $it) {
        $units += (int) $it['qty'];
        $names[] = strtolower((string) $it['name']);
    }
    $total = cssp_order_total($o);
    $status = (string) $o['status'];
    $group = $status === 'cancelled' ? 'cancelled' : ($status === 'delivered' ? 'delivered' : 'active');
    $search = strtolower($o['order_no'] . ' ' . implode(' ', $names));

    $h = '<details class="ac-order" data-group="' . h($group) . '" data-search="' . h($search) . '"' . ($open ? ' open' : '') . '>';
    $h .= '<summary>'
        . '<span class="ac-o-id"><b>' . h($o['order_no']) . '</b><small>' . h(date('M j, Y', (int) $o['created_at'])) . ' · ' . $units . ($units === 1 ? ' item' : ' items') . '</small></span>'
        . '<span class="ac-badge s-' . h($status) . '"><i></i>' . h(CSSP_STATUS_LABEL[$status] ?? $status) . '</span>'
        . '<span class="ac-o-total">' . ac_price($total) . '</span>'
        . '<i class="fa-solid fa-chevron-down ac-chev" aria-hidden="true"></i>'
        . '</summary>';
    $h .= '<div class="ac-o-body">' . ac_tracker($o);

    $meta = [];
    if ($status === 'delivered' && (int) $o['eta'] > 0) {
        $meta[] = ['Delivered', date('M j, Y', (int) $o['eta'])];
    } elseif ($status !== 'cancelled' && (int) $o['eta'] > 0) {
        $meta[] = ['Estimated delivery', date('M j, Y', (int) $o['eta'])];
    }
    if ($o['courier'] !== '') {
        $meta[] = ['Courier', (string) $o['courier']];
    }
    if ($o['tracking_no'] !== '') {
        $meta[] = ['Tracking no.', (string) $o['tracking_no']];
    }
    if ($o['payment'] !== '') {
        $paymentLabel = (string) $o['payment'];
        if ($paymentLabel === 'Cash on Delivery' && ($o['payment_status'] ?? 'pending') !== 'paid') {
            $paymentLabel .= ' · awaiting confirmation';
        } elseif (($o['payment_status'] ?? '') === 'simulated_authorized') {
            $paymentLabel .= ' · simulated authorization';
        } elseif (($o['payment_status'] ?? '') === 'paid') {
            $paymentLabel .= ' · confirmed';
        }
        $meta[] = ['Payment', $paymentLabel];
    }
    if ($meta) {
        $h .= '<dl class="ac-meta">';
        foreach ($meta as $m) {
            $h .= '<div><dt>' . h($m[0]) . '</dt><dd>' . h($m[1]) . '</dd></div>';
        }
        $h .= '</dl>';
    }

    $h .= '<div class="ac-o-cols"><div class="ac-items"><h4>Items</h4><ul>';
    foreach ($o['items'] as $it) {
        $line = (float) $it['price'] * (int) $it['qty'];
        $h .= '<li><span class="ac-it-n"><b>' . h($it['name']) . '</b>'
            . ($it['variant'] !== '' ? '<small>' . h($it['variant']) . '</small>' : '')
            . '</span><span class="ac-it-q">× ' . (int) $it['qty'] . '</span><span class="ac-it-p">' . ac_price($line) . '</span></li>';
    }
    $sub = 0.0;
    foreach ($o['items'] as $it) {
        $sub += (float) $it['price'] * (int) $it['qty'];
    }
    $h .= '</ul><div class="ac-sum">'
        . '<div><span>Subtotal</span><span>' . ac_price($sub) . '</span></div>'
        . (!empty($o['discount']) ? '<div><span>Voucher discount</span><span>−' . ac_price((float) $o['discount']) . '</span></div>' : '')
        . '<div><span>Delivery</span><span>' . ((float) $o['shipping'] > 0 ? ac_price((float) $o['shipping']) : (!empty($o['shipping_tbc']) ? 'To be confirmed' : 'Free')) . '</span></div>'
        . '<div class="t"><span>Total</span><span>' . ac_price($total) . '</span></div></div></div>';

    $h .= '<div class="ac-ship"><h4>Delivering to</h4><p>' . nl2br(h($o['ship_to'] !== '' ? $o['ship_to'] : 'No address saved with this order.')) . '</p>';
    if ($o['notes'] !== '') {
        $h .= '<h4>Notes</h4><p>' . nl2br(h($o['notes'])) . '</p>';
    }
    $h .= '</div></div>';

    $h .= '<div class="ac-actions">'
        . '<button type="button" class="pill o" data-print><i class="fa-solid fa-print"></i> Print receipt</button>'
        . '<a class="pill o" href="mailto:hello@example.com?subject=' . rawurlencode('Question about order ' . $o['order_no']) . '"><i class="fa-solid fa-envelope"></i> Ask about this order</a>';
    if ($status === 'delivered' && ($o['payment'] ?? '') === 'Cash on Delivery' && ($o['payment_status'] ?? 'pending') === 'pending' && !empty($o['api'])) {
        $h .= '<button type="button" class="pill" data-confirm-cod="' . h($o['order_no']) . '"><i class="fa-solid fa-circle-check"></i> Confirm cash payment received</button>';
    }
    if ($status === 'delivered' && !empty($o['api'])) {
        $h .= '<div class="ac-order-feedback" data-order-feedback="' . (int) $o['id'] . '" data-order-number="' . h($o['order_no']) . '"></div>';
    }
    if (in_array($status, ['placed', 'confirmed'], true) && empty($o['api'])) {
        $h .= '<form method="post" action="account.php#orders" data-confirm="Cancel order ' . h($o['order_no']) . '? This cannot be undone.">'
            . '<input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="action" value="cancel_order">'
            . '<input type="hidden" name="order_no" value="' . h($o['order_no']) . '">'
            . '<button type="submit" class="pill o ac-danger"><i class="fa-solid fa-ban"></i> Cancel order</button></form>';
    }
    return $h . '</div></div></details>';
}

/* ---------- load data, handle forms ---------- */
$errors = [];
$old = [];
$active = 'overview';
$flash = $_SESSION['cssp_flash'] ?? null;
unset($_SESSION['cssp_flash']);

try {
    $profile = cssp_profile_get($who);
} catch (Throwable $e) {
    error_log('[cssp account] ' . $e->getMessage());
    http_response_code(500);
    exit('The account page is temporarily unavailable.');
}

function ac_done(string $msg, string $tab): void
{
    $_SESSION['cssp_flash'] = ['ok', $msg];
    header('Location: account.php#' . $tab);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $tokOk = isset($_POST['csrf']) && hash_equals($csrf, (string) $_POST['csrf']);
    $phoneRx = '/^\+?[0-9]{7,15}$/';

    if (!$tokOk) {
        $flash = ['err', 'Your session expired. Please try again.'];
    } else {
        try {
            if ($action === 'save_profile') {
                $active = 'profile';
                $f = [
                    'full_name' => ac_str('full_name', 80),
                    'email' => ac_str('email', 120),
                    'phone' => ac_str('phone', 20),
                    'company' => ac_str('company', 100),
                    'job_title' => ac_str('job_title', 60),
                    'avatar_color' => ac_str('avatar_color', 12),
                ];
                if (empty($who['demo'])) { // name + email come from the login account
                    $f['full_name'] = $who['name'] !== '' ? $who['name'] : (string) $profile['full_name'];
                    $f['email'] = $who['email'] !== '' ? $who['email'] : (string) $profile['email'];
                }
                $e = [];
                if ($f['full_name'] === '') {
                    $e['full_name'] = 'Please enter your name.';
                }
                if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
                    $e['email'] = 'Enter a valid email address.';
                }
                if ($f['phone'] !== '' && !preg_match($phoneRx, $f['phone'])) {
                    $e['phone'] = 'Use 7 to 15 digits with an optional leading +.';
                }
                if (!in_array($f['avatar_color'], CSSP_AVATARS, true)) {
                    $f['avatar_color'] = 'forest';
                }
                if ($e) {
                    $errors['profile'] = $e;
                    $old['profile'] = $f;
                    $flash = ['err', 'Please fix the highlighted fields.'];
                } else {
                    cssp_profile_save($who['key'], $f);
                    ac_done('Your profile was updated.', 'profile');
                }
            } elseif ($action === 'save_prefs') {
                $active = 'preferences';
                cssp_prefs_save($who['key'], isset($_POST['notify_orders']), isset($_POST['notify_promos']));
                ac_done('Notification settings saved.', 'preferences');
            } elseif ($action === 'address_save') {
                $active = 'addresses';
                $id = isset($_POST['address_id']) ? (int) $_POST['address_id'] : null;
                $a = [
                    'label' => ac_str('label', 30),
                    'recipient' => ac_str('recipient', 80),
                    'phone' => ac_str('phone', 20),
                    'line1' => ac_str('line1', 120),
                    'line2' => ac_str('line2', 120),
                    'city' => ac_str('city', 60),
                    'province' => ac_str('province', 60),
                    'postal' => ac_str('postal', 12),
                    'country' => ac_str('country', 60),
                    'is_default' => isset($_POST['is_default']) ? 1 : 0,
                ];
                $e = [];
                if ($a['recipient'] === '') {
                    $e['recipient'] = 'Who receives the order?';
                }
                if ($a['phone'] !== '' && !preg_match($phoneRx, $a['phone'])) {
                    $e['phone'] = 'Use 7 to 15 digits with an optional leading +.';
                }
                if ($a['line1'] === '') {
                    $e['line1'] = 'Enter the street address.';
                }
                if ($a['city'] === '') {
                    $e['city'] = 'Enter the city.';
                }
                if ($a['province'] === '') {
                    $e['province'] = 'Enter the province.';
                }
                if ($a['country'] === '') {
                    $e['country'] = 'Enter the country.';
                }
                if (!preg_match('/^[0-9]{3,12}$/', $a['postal'])) {
                    $e['postal'] = 'Use a postal code containing 3 to 12 digits.';
                }
                $existing = cssp_addresses($who['key']);
                if ($id === null && count($existing) >= 10) {
                    $e['label'] = 'You can save up to 10 addresses.';
                }
                if ($id !== null && !in_array($id, array_map(static fn($r) => (int) $r['id'], $existing), true)) {
                    $e['label'] = 'That address no longer exists.';
                }
                $fk = $id === null ? 'addr_new' : 'addr_' . $id;
                if ($e) {
                    $errors[$fk] = $e;
                    $old[$fk] = $a;
                    $flash = ['err', 'Please fix the highlighted fields.'];
                } else {
                    cssp_address_save($who['key'], $id, $a);
                    ac_done($id === null ? 'Address added.' : 'Address updated.', 'addresses');
                }
            } elseif ($action === 'address_delete') {
                $active = 'addresses';
                cssp_address_delete($who['key'], (int) ($_POST['address_id'] ?? 0));
                ac_done('Address removed.', 'addresses');
            } elseif ($action === 'address_default') {
                $active = 'addresses';
                cssp_address_default($who['key'], (int) ($_POST['address_id'] ?? 0));
                ac_done('Default address changed.', 'addresses');
            } elseif ($action === 'cancel_order') {
                $active = 'orders';
                if (cssp_order_cancel($who, (string) ($_POST['order_no'] ?? ''))) {
                    ac_done('Order cancelled.', 'orders');
                }
                $flash = [
                    'err',
                    !empty($who['demo'])
                    ? 'Sample orders in the preview cannot be cancelled.'
                    : 'This order can no longer be cancelled online. Please contact us.'
                ];
            }
        } catch (Throwable $e) {
            error_log('[cssp account] ' . $e->getMessage());
            $flash = ['err', 'Something went wrong while saving. Please try again.'];
        }
    }
    $profile = cssp_profile_get($who);
}

$addresses = cssp_addresses($who['key']);
$orders = cssp_orders($who);
$savedPayments = cssp_saved_payment_methods($who['key']);

/* ---------- numbers for the header ---------- */
$inProgress = 0;
$spent = 0.0;
foreach ($orders as $o) {
    if (in_array($o['status'], ['placed', 'confirmed', 'production', 'ready_to_ship', 'shipped'], true)) {
        $inProgress++;
    }
    if ($o['status'] !== 'cancelled') {
        $spent += cssp_order_total($o);
    }
}
$current = null;
foreach ($orders as $o) {
    if (in_array($o['status'], ['placed', 'confirmed', 'production', 'shipped'], true)) {
        $current = $o;
        break;
    }
}

$name = $profile['full_name'] !== '' ? $profile['full_name'] : ($who['name'] !== '' ? $who['name'] : 'there');
$first = preg_split('/\s+/', trim($name))[0] ?? $name;
$avatar = in_array($profile['avatar_color'], CSSP_AVATARS, true) ? $profile['avatar_color'] : 'forest';
$pf = $old['profile'] ?? $profile;
$defAddr = $addresses[0] ?? null;
$logoutOk = !$who['demo'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    
    <title>My account · CSSP Garments Trading</title>
    <link rel="icon" href="./assets/logo.png" />

    <script>
        (function () {
            var r = document.documentElement;
            r.classList.add('js');
            try {
                var t = localStorage.getItem('cssp-theme');
                if (t !== 'dark' && t !== 'light') t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                r.setAttribute('data-theme', t);
            } catch (e) { r.setAttribute('data-theme', 'light'); }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <script src="<?= cssp_asset('./js files/site_state.js') ?>"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= cssp_asset('./css files/style.css') ?>">
    <link rel="stylesheet" href="<?= cssp_asset('./css files/account.css') ?>">
</head>

<body class="ac-body">
    <nav class="nav scrolled" id="nav" aria-label="Main">
        <a class="brand" href="./index.php#top" aria-label="CSSP home"><img src="./assets/logo.png" alt="">CSSP</a>
        <ul class="menu" id="menu">
            <li class="dd">
                <button class="ddb" aria-expanded="false">Products <i class="fa-solid fa-chevron-down"></i></button>
                <div class="panel mega">
                    <div class="col">
                        <h4>Uniforms</h4>
                        <div class="mega-feature-card"><img src="./assets/UNIFORM_MEGA MENU.png" alt=""></div>
                        <p>Maritime &amp; Culinary Uniforms</p>
                        <a class="pill" href="./products.php#uniforms">Gear Up</a>
                    </div>
                    <div class="col">
                        <h4>Safety Footwear</h4>
                        <div class="mega-feature-card"><img src="./assets/SAFETYFOOTWEAR_MEGA MENU.png" alt=""></div>
                        <p>Steel-toe Safety Shoe</p>
                        <a class="pill" href="./products.php#safety-footwears">Secure Step</a>
                    </div>
                </div>
            </li>
            <li class="dd">
                <button class="ddb" aria-expanded="false">About Us <i class="fa-solid fa-chevron-down"></i></button>
                <div class="panel cols">
                    <div class="col">
                        <h4>Company</h4>
                        <a href="./aboutus.php#overview"><i class="fa-solid fa-anchor"></i>Our Story</a>
                        <a href="./aboutus.php#owner"><i class="fa-solid fa-people-group"></i>Our Craft</a>
                        <a href="./aboutus.php#locations"><i class="fa-solid fa-house"></i>Location</a>
                    </div>
                    <div class="col">
                        <h4>Support</h4>
                        <a href="./index.php#support"><i class="fa-solid fa-circle-question"></i>FAQ</a>
                        <a href="./contactus.php"><i class="fa-solid fa-envelope"></i>Contact Us</a>
                    </div>
                </div>
            </li>
            <li class="only-m"><a class="ddb" href="./account.php" aria-current="page"><i class="fa-solid fa-circle-user"></i>&nbsp; Account</a></li>
            <li class="only-m"><a class="ddb" href="./products.php"><i class="fa-solid fa-magnifying-glass"></i>&nbsp; Search products</a></li>
        </ul>
        <div class="ctl">
            <div class="dd">
                <button class="cur" aria-expanded="false" aria-label="Currency">
                    <i class="fa-solid fa-coins"></i><span id="curCode">PHP</span><i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="panel curp">
                    <button data-cur="PHP">₱ PHP</button><button data-cur="USD">$ USD</button><button data-cur="EUR">€ EUR</button>
                </div>
            </div>
            <a class="ib" id="cartBtn" href="./products.php?checkout=1" aria-label="Open cart">
                <i class="fa-solid fa-cart-shopping"></i><span class="badge-c" id="cartCount">0</span>
            </a>
            <a class="ib" id="searchBtn" href="./products.php" aria-label="Search products"><i class="fa-solid fa-magnifying-glass"></i></a>
            <a class="ib is-here" id="acct" href="./account.php" aria-label="Your account" aria-current="page"><i class="fa-solid fa-circle-user"></i></a>
            <button class="ib" id="tg" aria-label="Toggle theme"><i class="fa-solid fa-moon"></i></button>
            <a class="pill" href="./contactus.php">Get a Quote</a>
            <button class="ib burger" id="burger" aria-label="Menu" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
        </div>
    </nav>

    <main class="ac" id="acMain" data-active="<?= h($active) ?>">
        <?php if (!empty($who['demo'])): ?>
            <p class="ac-demo"><i class="fa-solid fa-flask"></i> Preview mode: you are seeing a sample customer and sample
                orders. Real customers see their own details here once they log in.</p>
        <?php endif; ?>

        <header class="ac-hero">
            <div class="ac-who">
                <span class="ac-av ac-av--<?= h($avatar) ?>" id="acAvatar"
                    aria-hidden="true"><?= h(ac_initials($name)) ?></span>
                <div>
                    <p class="lbl">[ My account ]</p>
                    <h1>Hi, <?= h($first) ?>.</h1>
                    <p class="ac-sub">
                        <?= h($profile['email']) ?><?= $profile['company'] !== '' ? ' · ' . h($profile['company']) : '' ?>
                        · Customer since <?= h(date('F Y', (int) $profile['created_at'])) ?>
                    </p>
                </div>
            </div>
            <div class="ac-hero-act">
                <a class="pill" href="./products.php"><i class="fa-solid fa-bag-shopping"></i> Shop products</a>
                <?php if ($logoutOk): ?><button class="pill o" type="button" data-logout><i
                            class="fa-solid fa-right-from-bracket"></i> Log out</button><?php endif; ?>
            </div>
        </header>

        <?php if ($flash): ?>
            <div class="ac-flash <?= $flash[0] === 'ok' ? 'ok' : 'err' ?>" role="status" id="acFlash">
                <i class="fa-solid fa-<?= $flash[0] === 'ok' ? 'circle-check' : 'triangle-exclamation' ?>"></i>
                <span><?= h($flash[1]) ?></span>
                <button type="button" aria-label="Dismiss" data-dismiss><i class="fa-solid fa-xmark"></i></button>
            </div>
        <?php endif; ?>

        <div class="ac-stats">
            <div class="ac-stat"><span>Orders</span><b><?= count($orders) ?></b></div>
            <div class="ac-stat"><span>In progress</span><b><?= $inProgress ?></b></div>
            <div class="ac-stat"><span>Total ordered</span><b><?= ac_price($spent) ?></b></div>
            <div class="ac-stat"><span>Saved addresses</span><b><?= count($addresses) ?></b></div>
        </div>

        <div class="ac-layout">
            <div class="ac-tabs" role="tablist" aria-label="Account sections">
                <button role="tab" data-tab="overview"><i
                        class="fa-solid fa-table-columns"></i><span>Overview</span></button>
                <button role="tab" data-tab="orders"><i class="fa-solid fa-box"></i><span>Orders</span></button>
                <button role="tab" data-tab="support"><i class="fa-solid fa-message"></i><span>Messages</span></button>
                <button role="tab" data-tab="profile"><i class="fa-solid fa-user"></i><span>Profile</span></button>
                <button role="tab" data-tab="addresses"><i
                        class="fa-solid fa-location-dot"></i><span>Addresses</span></button>
                <button role="tab" data-tab="preferences"><i
                        class="fa-solid fa-sliders"></i><span>Preferences</span></button>
            </div>

            <div class="ac-panels">
                <!-- OVERVIEW -->
                <div class="ac-panel" data-panel="overview" role="tabpanel">
                    <div class="ac-card">
                        <div class="ac-card-h">
                            <h2>Current order</h2><?php if ($current): ?><a href="#orders" data-go="orders">All orders
                                    <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
                        </div>
                        <?php if ($current): ?>
                            <p class="ac-cur-id"><b><?= h($current['order_no']) ?></b> · placed
                                <?= h(date('M j, Y', (int) $current['created_at'])) ?> ·
                                <?= ac_price(cssp_order_total($current)) ?>
                            </p>
                            <?= ac_tracker($current) ?>
                            <?php if ((int) $current['eta'] > 0): ?>
                                <p class="ac-note"><i class="fa-solid fa-calendar-check"></i> Estimated delivery
                                    <b><?= h(date('l, M j', (int) $current['eta'])) ?></b>
                                </p><?php endif; ?>
                        <?php else: ?>
                            <div class="ac-empty"><i class="fa-solid fa-box-open"></i>
                                <p>Nothing is on its way right now.</p><a class="pill" href="./products.php">Browse
                                    products</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ac-two">
                        <div class="ac-card">
                            <div class="ac-card-h">
                                <h2>Recent orders</h2><a href="#orders" data-go="orders">View all</a>
                            </div>
                            <?php if ($orders): ?>
                                <ul class="ac-recent">
                                    <?php foreach (array_slice($orders, 0, 3) as $o): ?>
                                        <li><span><b><?= h($o['order_no']) ?></b><small><?= h(date('M j, Y', (int) $o['created_at'])) ?></small></span>
                                            <span
                                                class="ac-badge s-<?= h($o['status']) ?>"><i></i><?= h(CSSP_STATUS_LABEL[$o['status']] ?? $o['status']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="ac-muted">You have not placed an order yet.</p>
                            <?php endif; ?>
                        </div>
                        <div class="ac-card">
                            <div class="ac-card-h">
                                <h2>Your details</h2><a href="#profile" data-go="profile">Edit</a>
                            </div>
                            <dl class="ac-kv">
                                <div>
                                    <dt>Name</dt>
                                    <dd><?= h($name) ?></dd>
                                </div>
                                <div>
                                    <dt>Email</dt>
                                    <dd><?= h($profile['email'] ?: '—') ?></dd>
                                </div>
                                <div>
                                    <dt>Phone</dt>
                                    <dd><?= h($profile['phone'] ?: '—') ?></dd>
                                </div>
                                <div>
                                    <dt>Company</dt>
                                    <dd><?= h($profile['company'] ?: '—') ?></dd>
                                </div>
                                <div>
                                    <dt>Delivery</dt>
                                    <dd><?= $defAddr ? h($defAddr['line1'] . ', ' . $defAddr['city']) : '<a href="#addresses" data-go="addresses">Add an address</a>' ?>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <!-- ORDERS -->
                <div class="ac-panel" data-panel="orders" role="tabpanel">
                    <div class="ac-card">
                        <div class="ac-card-h">
                            <h2>Your orders</h2><span class="ac-count" id="acCount"><?= count($orders) ?> total</span>
                        </div>
                        <?php if ($orders): ?>
                            <div class="ac-filter">
                                <div class="ac-search"><i class="fa-solid fa-magnifying-glass"></i><input id="acQ"
                                        type="search" placeholder="Search order number or product" autocomplete="off"
                                        aria-label="Search orders"></div>
                                <div class="ac-chips" id="acChips" role="group" aria-label="Filter by status">
                                    <button type="button" class="on" data-f="all">All</button>
                                    <button type="button" data-f="active">In progress</button>
                                    <button type="button" data-f="delivered">Delivered</button>
                                    <button type="button" data-f="cancelled">Cancelled</button>
                                </div>
                            </div>
                            <div class="ac-orders" id="acOrders">
                                <?php foreach ($orders as $i => $o) {
                                    echo ac_order($o, $csrf, false);
                                } ?>
                            </div>
                            <p class="ac-muted ac-none" id="acNone" hidden>No orders match your search.</p>
                        <?php else: ?>
                            <div class="ac-empty"><i class="fa-solid fa-box-open"></i>
                                <p>Your orders will appear here after you check out.</p><a class="pill"
                                    href="./products.php">Start shopping</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ac-panel" data-panel="support" role="tabpanel">
                    <div class="ac-card">
                        <div class="ac-card-h"><h2>Messages &amp; feedback</h2><span class="ac-count">Send a question or review</span></div>
                        <form id="accountSupportForm" class="ac-support-form" novalidate>
                            <label>Concern type
                                <select name="category" required>
                                    <option value="concern">Concern / question</option>
                                    <option value="feedback">Rating &amp; feedback</option>
                                </select>
                            </label>
                            <label>Subject<input name="subject" maxlength="160" required></label>
                            <label id="accountRatingWrap" hidden>Rating
                                <select name="rating"><option value="">Choose rating</option><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Fair</option><option value="2">2 - Poor</option><option value="1">1 - Very poor</option></select>
                            </label>
                            <label>Message<textarea name="message" rows="4" maxlength="3000" required></textarea></label>
                            <p class="ac-muted" id="accountSupportStatus" role="status" aria-live="polite"></p>
                            <button class="pill" type="submit">Send message</button>
                        </form>
                    </div>
                    <div class="ac-card">
                        <div class="ac-card-h"><h2>Your message history</h2><button type="button" class="pill o" id="refreshSupport">Refresh</button></div>
                        <div id="accountSupportThreads" class="ac-support-threads"></div>
                    </div>
                </div>

                <!-- PROFILE -->
                <div class="ac-panel" data-panel="profile" role="tabpanel">
                    <form class="ac-card ac-form" method="post" action="account.php#profile" novalidate>
                        <div class="ac-card-h">
                            <h2>Profile</h2>
                        </div>
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="save_profile">
                        <?php $pe = $errors['profile'] ?? []; ?>
                        <div class="ac-grid">
                            <?php $ro = empty($who['demo']) ? ['readonly' => 'readonly'] : []; ?>
                            <?= ac_f('Full name', 'pf-name', 'full_name', (string) $pf['full_name'], ['error' => $pe['full_name'] ?? '', 'attrs' => array_merge(['maxlength' => 80, 'autocomplete' => 'name', 'required' => 'required'], $ro)]) ?>
                            <?= ac_f('Email', 'pf-email', 'email', (string) $pf['email'], ['type' => 'email', 'error' => $pe['email'] ?? '', 'attrs' => array_merge(['maxlength' => 120, 'autocomplete' => 'email', 'required' => 'required'], $ro)]) ?>
                            <?= ac_f('Phone', 'pf-phone', 'phone', (string) $pf['phone'], ['type' => 'tel', 'error' => $pe['phone'] ?? '', 'attrs' => ['maxlength' => 16, 'autocomplete' => 'tel', 'placeholder' => '+639000000000']]) ?>
                            <?= ac_f('Company / vessel', 'pf-company', 'company', (string) $pf['company'], ['attrs' => ['maxlength' => 100, 'autocomplete' => 'organization']]) ?>
                            <?= ac_f('Job title', 'pf-job', 'job_title', (string) $pf['job_title'], ['attrs' => ['maxlength' => 60, 'autocomplete' => 'organization-title']]) ?>
                        </div>

                        <?php if (empty($who['demo'])): ?>
                            <p class="ac-muted ac-hint"><i class="fa-solid fa-lock"></i> Your name and email come from your
                                login account. Contact us if they need to change.</p><?php endif; ?>
                        <fieldset class="ac-swatches">
                            <legend>Avatar colour</legend>
                            <div class="ac-sw-row">
                                <?php foreach (CSSP_AVATARS as $c): ?>
                                    <label class="ac-sw ac-av--<?= h($c) ?>" title="<?= h(ucfirst($c)) ?>">
                                        <input type="radio" name="avatar_color" value="<?= h($c) ?>"
                                            <?= ($pf['avatar_color'] === $c) ? 'checked' : '' ?>>
                                        <span class="sr-only"><?= h(ucfirst($c)) ?></span><i class="fa-solid fa-check"
                                            aria-hidden="true"></i>
                                    </label>
                                <?php endforeach; ?>
                                <span class="ac-av ac-av--<?= h($pf['avatar_color']) ?>" id="acAvPrev"
                                    aria-hidden="true"><?= h(ac_initials((string) $pf['full_name'])) ?></span>
                            </div>
                        </fieldset>

                        <div class="ac-actions"><button class="pill" type="submit"><i
                                    class="fa-solid fa-floppy-disk"></i> Save profile</button></div>
                    </form>
                </div>

                <!-- ADDRESSES -->
                <div class="ac-panel" data-panel="addresses" role="tabpanel">
                    <div class="ac-card">
                        <div class="ac-card-h">
                            <h2>Delivery addresses</h2><span class="ac-count"><?= count($addresses) ?>/10</span>
                        </div>
                        <?php if (!$addresses): ?>
                            <div class="ac-empty"><i class="fa-solid fa-location-dot"></i>
                                <p>Save an address so checkout is one tap faster.</p>
                            </div>
                        <?php endif; ?>
                        <div class="ac-addrs">
                            <?php foreach ($addresses as $a):
                                $aid = (int) $a['id'];
                                $fk = 'addr_' . $aid;
                                $open = isset($errors[$fk]);
                                $av = $old[$fk] ?? $a; ?>
                                <article class="ac-addr<?= $a['is_default'] ? ' is-def' : '' ?>">
                                    <header>
                                        <b><?= h($a['label'] !== '' ? $a['label'] : 'Address') ?></b>
                                        <?php if ($a['is_default']): ?><span class="ac-tag"><i class="fa-solid fa-star"></i>
                                                Default</span><?php endif; ?>
                                    </header>
                                    <p><?= h($a['recipient']) ?><?= $a['phone'] !== '' ? ' · ' . h($a['phone']) : '' ?><br>
                                        <?= h($a['line1']) ?>     <?= $a['line2'] !== '' ? ', ' . h($a['line2']) : '' ?><br>
                                        <?= h($a['city']) ?>, <?= h($a['province']) ?>
                                        <?= h($a['postal']) ?><br><?= h($a['country']) ?>
                                    </p>
                                    <div class="ac-addr-act">
                                        <?php if (!$a['is_default']): ?>
                                            <form method="post" action="account.php#addresses"><input type="hidden" name="csrf"
                                                    value="<?= h($csrf) ?>"><input type="hidden" name="action"
                                                    value="address_default"><input type="hidden" name="address_id"
                                                    value="<?= $aid ?>"><button class="ac-link" type="submit">Make
                                                    default</button></form>
                                        <?php endif; ?>
                                        <form method="post" action="account.php#addresses"
                                            data-confirm="Remove this address?"><input type="hidden" name="csrf"
                                                value="<?= h($csrf) ?>"><input type="hidden" name="action"
                                                value="address_delete"><input type="hidden" name="address_id"
                                                value="<?= $aid ?>"><button class="ac-link ac-danger"
                                                type="submit">Remove</button></form>
                                    </div>
                                    <details class="ac-edit" <?= $open ? ' open' : '' ?>>
                                        <summary><i class="fa-solid fa-pen"></i> Edit</summary>
                                        <?= ac_addr_form('a' . $aid, $av, $errors[$fk] ?? [], $aid, $csrf) ?>
                                    </details>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <?php if (count($addresses) < 10): ?>
                            <details class="ac-add" <?= isset($errors['addr_new']) ? ' open' : '' ?>>
                                <summary class="pill o"><i class="fa-solid fa-plus"></i> Add a new address</summary>
                                <?= ac_addr_form('new', $old['addr_new'] ?? [], $errors['addr_new'] ?? [], null, $csrf) ?>
                            </details>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- PREFERENCES -->
                <div class="ac-panel" data-panel="preferences" role="tabpanel">
                    <div class="ac-card">
                        <div class="ac-card-h">
                            <h2>Appearance &amp; currency</h2><span class="ac-count">Saved on this device</span>
                        </div>
                        <div class="ac-pref">
                            <div>
                                <h3>Theme</h3>
                                <div class="ac-seg" id="acTheme" role="radiogroup" aria-label="Theme">
                                    <button type="button" role="radio" data-theme-pick="light"><i
                                            class="fa-solid fa-sun"></i> Light</button>
                                    <button type="button" role="radio" data-theme-pick="dark"><i
                                            class="fa-solid fa-moon"></i> Dark</button>
                                    <button type="button" role="radio" data-theme-pick="system"><i
                                            class="fa-solid fa-desktop"></i> System</button>
                                </div>
                            </div>
                            <div>
                                <h3>Show prices in</h3>
                                <div class="ac-seg" id="acCur" role="radiogroup" aria-label="Currency">
                                    <button type="button" role="radio" data-cur="PHP">₱ PHP</button>
                                    <button type="button" role="radio" data-cur="USD">$ USD</button>
                                    <button type="button" role="radio" data-cur="EUR">€ EUR</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form class="ac-card ac-form" method="post" action="account.php#preferences">
                        <div class="ac-card-h">
                            <h2>Email notifications</h2>
                        </div>
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="save_prefs">
                        <label class="ac-switch"><input type="checkbox" name="notify_orders" value="1"
                                <?= $profile['notify_orders'] ? 'checked' : '' ?>><i></i>
                            <span><b>Order updates</b><small>Confirmation, production, shipping and delivery
                                    emails.</small></span></label>
                        <label class="ac-switch"><input type="checkbox" name="notify_promos" value="1"
                                <?= $profile['notify_promos'] ? 'checked' : '' ?>><i></i>
                            <span><b>News and offers</b><small>New uniforms, bulk pricing and the occasional
                                    promotion.</small></span></label>
                        <div class="ac-actions"><button class="pill" type="submit"><i
                                    class="fa-solid fa-floppy-disk"></i> Save notifications</button></div>
                    </form>

                    <div class="ac-card">
                        <div class="ac-card-h">
                            <h2>Saved simulation payment methods</h2>
                            <span class="ac-count"><?= count($savedPayments) ?> saved</span>
                        </div>
                        <p class="ac-muted">Only wallet identifiers and masked card details are kept. Passwords, PINs, OTPs, full card numbers and security codes are never stored.</p>
                        <?php if ($savedPayments): ?>
                            <ul class="ac-saved-payments">
                                <?php foreach ($savedPayments as $method):
                                    $methodName = ['gcash' => 'GCash', 'maya' => 'PayMaya', 'card' => 'Card'][$method['method']] ?? ucfirst($method['method']); ?>
                                    <li><span><b><?= h($methodName) ?></b><small><?= h(ac_payment_summary($method)) ?></small></span><i class="fa-solid fa-shield-halved" aria-label="Masked simulation data"></i></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="ac-muted">Your saved methods will appear here after you choose to save one during checkout.</p>
                        <?php endif; ?>
                    </div>

                    <div class="ac-card">
                        <div class="ac-card-h">
                            <h2>Need a hand?</h2>
                        </div>
                        <p class="ac-muted">To change your password or delete your account, contact us and we will help
                            you right away.</p>
                        <div class="ac-actions"><a class="pill o"
                                href="mailto:hello@example.com?subject=Account%20help"><i
                                    class="fa-solid fa-envelope"></i> Email support</a>
                            <?php if ($logoutOk): ?><button class="pill o" type="button" data-logout><i
                                        class="fa-solid fa-right-from-bracket"></i> Log out</button><?php endif; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer id="site-footer">
        <div class="wave" aria-hidden="true">
            <svg class="wv wv1" viewBox="0 0 2400 120" preserveAspectRatio="none">
                <path d="M0,70 Q300,10 600,70 T1200,70 T1800,70 T2400,70 V120 H0 Z" />
            </svg>
            <svg class="wv wv2" viewBox="0 0 2400 120" preserveAspectRatio="none">
                <path d="M0,66 Q150,14 300,66 T600,66 T900,66 T1200,66 T1500,66 T1800,66 T2100,66 T2400,66 V120 H0 Z" />
            </svg>
            <svg class="wv wv3" viewBox="0 0 2400 120" preserveAspectRatio="none">
                <path d="M0,88 Q100,48 200,88 T400,88 T600,88 T800,88 T1000,88 T1200,88 T1400,88 T1600,88 T1800,88 T2000,88 T2200,88 T2400,88 V120 H0 Z" />
            </svg>
        </div>
        <div class="fgrid">
            <div class="fbrand"><img src="./assets/logo.png" alt="CSSP logo">CSSP</div>
            <div>
                <h4>Navigation</h4>
                <a href="./aboutus.php">Story</a>
                <a href="./aboutus.php#owner">Craft</a>
                <a href="./products.php">Products</a>
            </div>
            <div>
                <h4>Contact</h4>
                <a href="tel:+639226537181">+63 922 653 7181</a>
                <a href="mailto:csspgarments@gmail.com">csspgarments@gmail.com</a>
                <a href="./contactus.php">Support</a>
            </div>
        </div>
        <div class="legal"><span>© 2026 CSSP Garments Trading</span><span>Privacy · Terms</span></div>
        <div class="ftk" aria-hidden="true">
            <div class="trk">
                <span>Maritime Coveralls <i class="fa-solid fa-anchor"></i></span>
                <span>Chef Uniforms <i class="fa-solid fa-anchor"></i></span>
                <span>Steel-toe Shoes <i class="fa-solid fa-anchor"></i></span>
                <span>Safety Helmets <i class="fa-solid fa-anchor"></i></span>
                <span>Life Jackets <i class="fa-solid fa-anchor"></i></span>
                <span>Winter Jackets <i class="fa-solid fa-anchor"></i></span>
                <span>Work Gloves <i class="fa-solid fa-anchor"></i></span>
                <span>Maritime Coveralls <i class="fa-solid fa-anchor"></i></span>
                <span>Chef Uniforms <i class="fa-solid fa-anchor"></i></span>
                <span>Steel-toe Shoes <i class="fa-solid fa-anchor"></i></span>
                <span>Safety Helmets <i class="fa-solid fa-anchor"></i></span>
                <span>Life Jackets <i class="fa-solid fa-anchor"></i></span>
                <span>Winter Jackets <i class="fa-solid fa-anchor"></i></span>
                <span>Work Gloves <i class="fa-solid fa-anchor"></i></span>
            </div>
        </div>
    </footer>

    <script src="<?= cssp_asset('./js files/input-guards.js') ?>"></script>
    <script src="<?= cssp_asset('./js files/account.js') ?>"></script>
    <script src="<?= cssp_asset('./js files/shop-core.js') ?>"></script>
    <script src="<?= cssp_asset('./js files/receipt.js') ?>"></script>
    <script src="<?= cssp_asset('./js files/checkout.js') ?>"></script>
</body>

</html>