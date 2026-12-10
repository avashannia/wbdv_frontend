<?php
/* Diagnostic. Shows what the shop's login API tells the account page (names of fields only, no values).
   Works on localhost only. Log in first, then open this page. Delete it when done. */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
require __DIR__ . '/account_data.php';
header('Content-Type: text/plain; charset=utf-8');
echo "Cookies the browser sent (names only): " . ($_COOKIE ? implode(', ', array_keys($_COOKIE)) : 'none') . "\n";
echo "Login cookie '" . CSSP_SESSION_COOKIE . "': " . (isset($_COOKIE[CSSP_SESSION_COOKIE]) ? 'present' : 'MISSING (not logged in?)') . "\n\n";

$s = cssp_api_request('auth.php', ['action' => 'session']);
echo "api/auth.php?action=session -> " . ($s === null ? "no usable answer (check the path, curl, or that Apache can reach 127.0.0.1)" : "ok") . "\n";
if ($s !== null) {
    echo "  authenticated: " . (!empty($s['authenticated']) ? 'yes' : 'no') . "\n";
    echo "  user fields: " . (isset($s['user']) && is_array($s['user']) ? implode(', ', array_keys($s['user'])) : '(none)') . "\n";
}
$o = cssp_api_request('orders.php');
echo "\napi/orders.php (GET) -> " . ($o === null ? "cannot list orders (the account page then uses its own table)" : "ok") . "\n";
if ($o !== null) {
    echo "  top-level keys: " . implode(', ', array_slice(array_keys($o), 0, 10)) . "\n";
    $first = $o['orders'][0] ?? ($o[0] ?? null);
    if (is_array($first)) {
        echo "  first order fields: " . implode(', ', array_keys($first)) . "\n";
    }
}
$who = cssp_identity();
echo "\nAccount page sees: " . ($who ? 'a logged-in customer (' . ($who['email'] !== '' ? 'email found' : 'no email') . ')' : 'nobody') . "\n";